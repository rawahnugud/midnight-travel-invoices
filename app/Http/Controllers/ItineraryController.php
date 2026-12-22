<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class ItineraryController extends Controller
{
    private function visible(Request $request, bool $removed = false)
    {
        $query = DB::table('saved_itineraries as s');
        if (! $request->user()->isAdmin()) {
            $query->where('s.user_id', $request->user()->id);
        }

        return $removed ? $query->whereNotNull('s.removed_at') : $query->whereNull('s.removed_at');
    }

    public function departures(Request $request)
    {
        $board = new \App\Support\DepartureBoard(new \DateTimeImmutable());
        $records = $this->visible($request)->join('users as u', 'u.id', '=', 's.user_id')
            ->select('s.id', 's.user_id', 's.details', 'u.username');
        $records->chunkById(100, function ($batch) use ($board) {
            $checked = [];
            foreach (DB::table('departure_checks')->whereIn('itinerary_id', $batch->pluck('id'))->get() as $row) {
                $checked[$row->itinerary_id.'-'.$row->segment.'-'.$row->passenger] = true;
            }
            foreach ($batch as $record) {
                try {
                    $trip = json_decode(Crypt::decryptString($record->details), true, 16, JSON_THROW_ON_ERROR);
                    $board->add($record, $trip, $checked);
                } catch (\Illuminate\Contracts\Encryption\DecryptException | \JsonException $exception) {
                    $board->unreadable++;
                }
            }
        }, 's.id', 'id');

        return response()->view('departures', [
            'pageTitle' => app()->getLocale() === 'ar' ? 'المغادرات' : 'Departures',
            'rows' => $board->rows(), 'unreadable' => $board->unreadable,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function followUp(Request $request, int $id)
    {
        $record = $this->visible($request)->where('s.id', $id)->first();
        abort_unless($record, 404);
        $data = $request->validate([
            'segment'=>'required|integer|min:0|max:49', 'passenger'=>'required|integer|min:0|max:99',
            'checked'=>'required|boolean',
        ]);
        $trip = json_decode(Crypt::decryptString($record->details), true, 16, JSON_THROW_ON_ERROR);
        abort_unless(isset($trip['segments'][$data['segment']], $trip['passengers'][$data['passenger']]), 404);
        $key = ['itinerary_id'=>$id, 'segment'=>$data['segment'], 'passenger'=>$data['passenger']];
        $checks = DB::table('departure_checks');
        if ($data['checked']) {
            $checks->upsert([$key + ['checked_by'=>$request->user()->id, 'checked_at'=>now()]],
                array_keys($key), ['checked_by', 'checked_at']);
        } else {
            $checks->where($key)->delete();
        }

        return response()->noContent();
    }

    public function changeHistory(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'required|integer|distinct|min:1',
            'restore' => 'required|boolean',
        ]);
        $restore = (bool) $data['restore'];
        DB::transaction(function () use ($request, $data, $restore) {
            $ids = $this->visible($request, $restore)->whereIn('s.id', $data['ids'])->pluck('s.id');
            abort_unless($ids->count() === count($data['ids']), 404);
            DB::table('saved_itineraries')->whereIn('id', $ids)
                ->update(['removed_at' => $restore ? null : now()]);
        });

        return response()->noContent();
    }

    public function history(Request $request)
    {
        $request->validate(['removed'=>'sometimes|boolean', 'search' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1|max:100000']);
        $query = $this->visible($request, $request->boolean('removed'))->join('users as u', 'u.id', '=', 's.user_id');
        $search = trim((string) $request->input('search'));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('s.names', 'like', '%'.$search.'%')
                    ->orWhere('s.pnr', 'like', '%'.$search.'%');
            });
        }
        $rows = $query->select('s.id', 's.pnr', 's.names', 's.updated_at', 'u.username')
            ->orderByDesc('s.updated_at')->orderByDesc('s.id')->simplePaginate(10);

        return response()->json(['items' => $rows->items(), 'more' => $rows->hasMorePages()])
            ->header('Cache-Control', 'private, no-store');
    }

    private function savedTrip(Request $request, int $id): array
    {
        $row = $this->visible($request)->where('s.id', $id)->first();
        abort_unless($row, 404);

        return json_decode(Crypt::decryptString($row->details), true, 16, JSON_THROW_ON_ERROR);
    }

    public function invoice(Request $request, int $id)
    {
        $trip = $this->savedTrip($request, $id);
        $invoice = \App\Support\ItineraryInvoice::draft(
            $trip, now()->format('Y-m-d'), \App\Models\BusinessSetting::get()->default_currency ?? 'USD',
            __('messages.flight_ticket')
        );
        return response()->view('invoices.new', ['invoice' => $invoice, 'tripReference' => $trip['pnr']])
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $id)
    {
        return response()->json($this->savedTrip($request, $id))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $request->validate(['source_id' => 'nullable|integer|min:1']);
        $rules = [
            'pnr' => ['required', 'regex:/^[A-Z0-9]{3,12}$/D', 'string'],
            'passengers' => 'required|array|min:1|max:100',
            'passengers.*' => 'array:name,ticket,passport',
            'passengers.*.passport' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{1,20}$/D'],
            'passengers.*.name' => 'required|string|max:90',
            'passengers.*.ticket' => ['nullable', 'string', 'regex:/^[0-9]{3}-?[0-9]{10}$/D'],
            'segments' => 'required|array|min:1|max:50',
            'segments.*' => 'array:airline,flight,from,to,dep,arr,report,originTerminal,destinationTerminal,cabin,bags,hand,legTicket,aircraft',
            'segments.*.legTicket' => ['nullable', 'string', 'regex:/^[0-9]{3}-?[0-9]{10}$/D'],
        ];
        foreach (['airline', 'flight', 'from', 'to', 'dep', 'arr'] as $field) {
            $rules['segments.*.'.$field] = 'required|string|max:90';
        }
        foreach (['report', 'originTerminal', 'destinationTerminal', 'cabin', 'bags', 'hand', 'aircraft'] as $field) {
            $rules['segments.*.'.$field] = 'nullable|string|max:90';
        }
        $data = $request->validate($rules);
        abort_unless(array_is_list($data['passengers']) && array_is_list($data['segments']), 422);
        $json = json_encode($data, JSON_THROW_ON_ERROR);
        $fingerprint = hash('sha256', $json);
        $user = $request->user();
        // An administrator reprinting a staff record must preserve its original owner.
        $owner = $user->id;
        if ($request->filled('source_id')) {
            $source = $this->visible($request)->where('s.id', (int) $request->input('source_id'))->first();
            abort_unless($source, 404);
            if ($source->fingerprint === $fingerprint) {
                $owner = $source->user_id;
            }
        }
        $now = now();
        DB::table('saved_itineraries')->upsert([[
            'user_id' => $owner,
            'pnr' => $data['pnr'],
            'names' => implode(' · ', array_column($data['passengers'], 'name')),
            'details' => Crypt::encryptString($json),
            'fingerprint' => $fingerprint,
            'created_at' => $now,
            'updated_at' => $now,
            'removed_at' => null,
        ]], ['user_id', 'fingerprint'], ['updated_at', 'removed_at']);

        return response()->noContent();
    }
}
