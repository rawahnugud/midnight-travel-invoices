<?php

namespace App\Http\Controllers;

use App\Models\BankLetter;
use App\Models\User;
use App\Support\TransferAmount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BankLetterController extends Controller
{
    public function access(Request $request, User $member)
    {
        abort_unless($request->user()->isAdmin() && $member->isStaff(), 403);
        $member->letter_access = $request->validate(['access' => 'required|in:off,general,bank,both'])['access'];
        $member->letter_granted_by = $member->letter_access === 'off' ? null : $request->user()->id;
        $member->save();

        return redirect()->route('letters.index')->with('access_saved', $member->username);
    }

    private function checkLetter(BankLetter $letter): void
    {
        abort_unless(auth()->user()->canManageLetter($letter), 403);
    }

    private function visibleLetters(User $actor)
    {
        abort_unless($actor->allowsLetters(), 403);
        $query = BankLetter::query();
        if (!$actor->isAdmin()) {
            $query->where('created_by', $actor->id);
            if (!$actor->allowsLetters('bank')) $query->where('details->type', 'general');
            if (!$actor->allowsLetters('general')) {
                $query->where(fn ($q) => $q->whereNull('details->type')->orWhere('details->type', 'bank'));
            }
        }
        return $query;
    }

    public function index(Request $request)
    {
        $actor = $request->user();
        abort_unless($actor->allowsLetters(), 403);
        $staff = $actor->isAdmin() ? User::where('role', 'staff')->orderBy('username')->get() : collect();
        $query = $this->visibleLetters($actor);
        $filter = $request->validate([
            'kind' => 'nullable|in:general,bank',
            'q' => 'nullable|string|max:150',
        ]);
        $kind = $filter['kind'] ?? null;
        if (!$actor->allowsLetters($kind)) $kind = null;
        if ($kind === 'general') $query->where('details->type', 'general');
        if ($kind === 'bank') $query->where(fn ($q) => $q->whereNull('details->type')->orWhere('details->type', 'bank'));
        $search = trim($filter['q'] ?? '');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                foreach (['recipient','bank','subject','reference','greeting'] as $field) {
                    $q->orWhere('details->'.$field, 'like', '%'.$search.'%');
                }
                if (preg_match('/^#?([0-9]+)$/', $search, $match)) $q->orWhere('id', $match[1]);
            });
        }
        $bin = $request->boolean('bin');
        $other = clone $query;
        if ($bin) $query->onlyTrashed();
        else $other->onlyTrashed();
        // Only offer a whole-bin action on an unfiltered view.
        $snapshot = $bin && $kind === null && $search === ''
            ? $this->binSnapshot($actor) : null;
        $otherCount = $other->count();
        $letters = $query->latest($bin ? 'deleted_at' : 'updated_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $authors = $actor->isAdmin()
            ? User::withTrashed()->whereIn('id', $letters->pluck('created_by')->merge($letters->pluck('deleted_by')))->pluck('username','id') : collect();

        return view('transfers.index', compact('actor','staff','letters','authors','kind','search','bin','otherCount','snapshot'));
    }

    private function binSnapshot(User $actor): array
    {
        $rows = $this->visibleLetters($actor)->onlyTrashed()->orderBy('id')->pluck('revision', 'id');
        return ['count' => $rows->count(), 'key' => hash('sha256', $rows->toJson())];
    }

    public function purge(Request $request, BankLetter $letter)
    {
        $this->checkLetter($letter);
        abort_unless($letter->trashed(), 404);
        $input = $request->validate(['revision' => 'required|integer|min:1', 'confirm' => 'accepted']);
        $removed = BankLetter::onlyTrashed()->whereKey($letter->id)
            ->where('revision', $input['revision'])->toBase()->delete();
        if (!$removed) return back()->withErrors(['bin' => __('letters.bin_changed')]);

        return redirect()->route('letters.index', ['bin'=>1] + $request->only('q','kind'))
            ->with('letter_notice', __('letters.purged', ['id'=>$letter->id]));
    }

    public function emptyBin(Request $request)
    {
        $actor = $request->user();
        abort_unless($actor->allowsLetters(), 403);
        $input = $request->validate(['confirm'=>'accepted', 'snapshot'=>'required|string|size:64']);
        $removed = DB::transaction(function () use ($input, $actor) {
            // SQLite keeps this read and delete in the same transaction. Recheck
            // even when the count is unchanged (a different letter may have been deleted).
            $current = $this->binSnapshot($actor);
            if (!$current['count'] || $current['key'] !== $input['snapshot']) return 0;
            return $this->visibleLetters($actor)->onlyTrashed()->toBase()->delete();
        }, 3);
        if (!$removed) return back()->withErrors(['bin' => __('letters.bin_changed')]);

        return redirect()->route('letters.index', ['bin'=>1])
            ->with('letter_notice', __('letters.emptied', ['count'=>$removed]));
    }

    public function destroy(Request $request, BankLetter $letter)
    {
        return $this->changeTrashState($request, $letter, false);
    }

    public function restore(Request $request, BankLetter $letter)
    {
        return $this->changeTrashState($request, $letter, true);
    }

    private function changeTrashState(Request $request, BankLetter $letter, bool $restore)
    {
        $this->checkLetter($letter);
        abort_unless($letter->trashed() === $restore, 404);
        $revision = (int) $request->validate(['revision' => 'required|integer|min:1'])['revision'];
        // Update the state and revision together so stale previews cannot overwrite a restored draft.
        $query = $restore ? BankLetter::onlyTrashed() : BankLetter::query();
        $changed = $query->whereKey($letter->id)->where('revision', $revision)->update([
            'deleted_at' => $restore ? null : now(),
            'deleted_by' => $restore ? null : $request->user()->id,
            'revision' => $revision + 1,
        ]);
        if (!$changed) return back()->withErrors(['revision' => __('letters.conflict')]);

        return redirect()->route('letters.index', $request->only('q', 'kind', 'bin'))
            ->with('letter_notice', __($restore ? 'letters.restored' : 'letters.deleted', ['id' => $letter->id]));
    }

    public function create()
    {
        abort_unless(auth()->user()->allowsLetters('bank'), 403);
        $defaults = config('bank_letters');
        $data = $defaults[app()->getLocale()] ?? $defaults['en'];
        return view('transfers.form', ['letter' => new BankLetter(), 'data' => $data, 'defaults' => $defaults]);
    }

    public function general()
    {
        abort_unless(auth()->user()->allowsLetters('general'), 403);
        return $this->generalForm(new BankLetter(), ['date' => today()->toDateString()]);
    }

    private function generalForm(BankLetter $letter, array $data)
    {
        $defaults = [];
        foreach (['en', 'ar'] as $lang) {
            $defaults[$lang] = [
                'signer' => config("bank_letters.$lang.signer"),
                'role' => config("bank_letters.$lang.role"),
                'closing' => __('letters.closing', [], $lang),
            ];
        }
        return view('transfers.general', compact('letter', 'data', 'defaults'));
    }

    public function edit(BankLetter $letter)
    {
        $this->checkLetter($letter);
        if (($letter->details['type'] ?? 'bank') === 'general') {
            return $this->generalForm($letter, $letter->details);
        }
        return view('transfers.form', ['letter' => $letter, 'data' => $letter->details]);
    }

    public function copy(BankLetter $letter)
    {
        $this->checkLetter($letter);
        if (($letter->details['type'] ?? 'bank') === 'general') {
            return $this->generalForm(new BankLetter(), array_merge($letter->details, ['date' => today()->toDateString()]));
        }
        return view('transfers.form', ['letter' => new BankLetter(), 'data' => array_merge($letter->details, ['date' => today()->toDateString()])]);
    }

    private function rules(bool $complete, bool $general): array
    {
        $presence = $complete ? 'required' : 'nullable';
        if ($general) {
            return [
                'type' => 'required|in:general',
                'language' => 'required|in:en,ar',
                'date' => 'required|date_format:Y-m-d',
                'recipient' => 'nullable|string|max:200',
                'reference' => 'nullable|string|max:80',
                'subject' => "$presence|string|max:200",
                'greeting' => 'nullable|string|max:200',
                'body' => "$presence|string|max:12000",
                'closing' => 'nullable|string|max:180',
                'signer' => "$presence|string|max:160",
                'role' => "$presence|string|max:120",
            ];
        }
        return [
            'language' => 'required|in:en,ar',
            'date' => 'required|date_format:Y-m-d',
            'bank' => "$presence|string|max:150",
            'holder' => "$presence|string|max:160",
            'account' => "$presence|regex:/^[0-9]{1,34}$/D",
            'signer' => "$presence|string|max:160",
            'role' => "$presence|string|max:120",
            'rows' => 'required|array|min:1|max:50',
            'rows.*' => 'required|array:name,account,amount',
            'rows.*.name' => "$presence|string|max:160",
            'rows.*.account' => "$presence|regex:/^[0-9]{1,34}$/D",
            'rows.*.amount' => [$presence, 'regex:/^[0-9]{1,10}(?:[.][0-9]{1,2})?$/D', 'numeric', 'gt:0'],
        ];
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->allowsLetters($request->input('type') === 'general' ? 'general' : 'bank'), 403);
        $data = $request->validate($this->rules($request->input('action') === 'print', $request->input('type') === 'general'));
        $letter = new BankLetter(['details' => $data]);
        $letter->created_by = $request->user()->id;
        $letter->save();
        return $this->saved($request, $letter);
    }

    public function update(Request $request, BankLetter $letter)
    {
        $this->checkLetter($letter);
        $revision = $request->validate(['revision' => 'required|integer|min:1'])['revision'];
        $data = $request->validate($this->rules($request->input('action') === 'print', ($letter->details['type'] ?? 'bank') === 'general'));
        $updated = BankLetter::whereKey($letter->id)->where('revision', $revision)
            ->update(['details' => json_encode($data, JSON_THROW_ON_ERROR), 'revision' => $revision + 1]);
        abort_unless($updated, 409, __('letters.conflict'));
        return $this->saved($request, $letter);
    }

    private function saved(Request $request, BankLetter $letter)
    {
        return redirect()->route($request->input('action') === 'print' ? 'letters.print' : 'letters.edit', $letter)
            ->with('success', __('letters.saved'));
    }

    public function print(BankLetter $letter)
    {
        $this->checkLetter($letter);
        $data = $letter->details;
        $general = ($data['type'] ?? 'bank') === 'general';
        $validator = Validator::make($data, $this->rules(true, $general));
        if ($validator->fails()) {
            return redirect()->route('letters.edit', $letter)->withErrors($validator);
        }
        $total = 0;
        if (!$general) {
            foreach ($data['rows'] as &$row) {
                $row['minor'] = TransferAmount::minor($row['amount']);
                $total += $row['minor'];
            }
            unset($row);
        }
        app()->setLocale($data['language']);
        $personalStamp = \App\Support\LetterMarks::image(auth()->user(), 'stamp');
        return response()->view('transfers.print', compact('letter', 'data', 'total', 'general', 'personalStamp'))->header('Cache-Control', 'private, no-store');
    }
}
