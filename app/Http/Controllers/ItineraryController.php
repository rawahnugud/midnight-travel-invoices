<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class ItineraryController extends Controller
{
    private function visible(Request $request)
    {
        $query = DB::table('saved_itineraries as s');
        if (! $request->user()->isAdmin()) {
            $query->where('s.user_id', $request->user()->id);
        }

        return $query;
    }

    public function history(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1|max:100000']);
        $query = $this->visible($request)->join('users as u', 'u.id', '=', 's.user_id');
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

    public function show(Request $request, int $id)
    {
        $row = $this->visible($request)->where('s.id', $id)->first();
        abort_unless($row, 404);

        return response()->json(json_decode(Crypt::decryptString($row->details), true, 16, JSON_THROW_ON_ERROR))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $request->validate(['source_id' => 'nullable|integer|min:1']);
        $rules = [
            'pnr' => ['required', 'regex:/^[A-Z0-9]{3,12}$/D', 'string'],
            'passengers' => 'required|array|min:1|max:100',
            'passengers.*' => 'array:name,ticket',
            'passengers.*.name' => 'required|string|max:90',
            'passengers.*.ticket' => ['nullable', 'string', 'regex:/^[0-9]{3}-?[0-9]{10}$/D'],
            'segments' => 'required|array|min:1|max:50',
            'segments.*' => 'array:airline,flight,from,to,dep,arr,report,originTerminal,destinationTerminal,cabin,bags,hand,legTicket',
            'segments.*.legTicket' => ['nullable', 'string', 'regex:/^[0-9]{3}-?[0-9]{10}$/D'],
        ];
        foreach (['airline', 'flight', 'from', 'to', 'dep', 'arr'] as $field) {
            $rules['segments.*.'.$field] = 'required|string|max:90';
        }
        foreach (['report', 'originTerminal', 'destinationTerminal', 'cabin', 'bags', 'hand'] as $field) {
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
        ]], ['user_id', 'fingerprint'], ['updated_at']);

        return response()->noContent();
    }
}
