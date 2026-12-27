<?php

namespace App\Http\Controllers;

use App\Models\BankLetter;
use App\Support\TransferAmount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BankLetterController extends Controller
{
    public function index()
    {
        return view('transfers.index', ['letters' => BankLetter::latest('updated_at')->orderByDesc('id')->paginate(20)]);
    }

    public function create()
    {
        $defaults = config('bank_letters');
        $data = $defaults[app()->getLocale()] ?? $defaults['en'];
        return view('transfers.form', ['letter' => new BankLetter(), 'data' => $data, 'defaults' => $defaults]);
    }

    public function general()
    {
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
        if (($letter->details['type'] ?? 'bank') === 'general') {
            return $this->generalForm($letter, $letter->details);
        }
        return view('transfers.form', ['letter' => $letter, 'data' => $letter->details]);
    }

    public function copy(BankLetter $letter)
    {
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
                'recipient' => "$presence|string|max:200",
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
        $data = $request->validate($this->rules($request->input('action') === 'print', $request->input('type') === 'general'));
        $letter = BankLetter::create(['details' => $data]);
        return $this->saved($request, $letter);
    }

    public function update(Request $request, BankLetter $letter)
    {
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
        return response()->view('transfers.print', compact('letter', 'data', 'total', 'general'))->header('Cache-Control', 'private, no-store');
    }
}
