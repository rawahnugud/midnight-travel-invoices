<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\ClientStatement;
use Illuminate\Http\Request;

class ClientStatementController extends Controller
{
    private function issued(Request $request)
    {
        $user = $request->user();
        $staff = $user->isStaff();
        abort_unless($staff || $user->isAdmin() || $user->isViewer(), 403);
        $issued = Invoice::listed()->whereIn('status', ['pending', 'paid']);
        if ($staff) {
            $issued->where('created_by', $user->id);
        }
        return $issued;
    }

    public function select(Request $request)
    {
        $invoices = $this->issued($request)->orderByDesc('invoice_date')->orderByDesc('id')
            ->get(['id', 'invoice_number', 'customer_name', 'branch', 'invoice_date', 'currency', 'status']);
        $selected = $request->isMethod('post') ? $request->input('ids', []) : [];
        $recipient = $request->isMethod('post') ? $request->input('recipient', '') : '';
        abort_unless(is_array($selected) && is_string($recipient), 422);

        return response()->view('invoices.select-statement', compact('invoices', 'selected', 'recipient'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request)
    {
        $issued = $this->issued($request);
        $input = $request->validate([
            'recipient' => 'required|string|max:120',
            'ids' => 'required|array|min:1|max:200',
            'ids.*' => 'required|integer|min:1|distinct',
        ]);
        $ids = array_values($input['ids']);
        $invoices = $issued->whereKey($ids)
            ->with(['lineItems', 'payments' => fn ($payments) => $payments->active()])
            ->orderBy('invoice_date')->orderBy('id')->get();
        $invoice = $invoices->first();
        if (!$invoice || count($ids) !== $invoices->count()
            || $invoices->contains(fn ($row) => $row->branch !== $invoice->branch)) {
            return redirect()->route('invoices.select-statement')->withInput()
                ->withErrors(['ids' => __('messages.statement_invalid')]);
        }
        $staff = $request->user()->isStaff();
        $customer = trim($input['recipient']);
        $outstanding = false;
        $statement = new ClientStatement($invoices, null, $invoice->branch, false);

        return response()->view('invoices.statement', compact(
            'invoice', 'customer', 'staff', 'statement', 'outstanding', 'ids'
        ))->header('Cache-Control', 'private, no-store');
    }

    public function __invoke(Request $request, Invoice $invoice)
    {
        $staff = $request->user()->isStaff();
        $issued = $this->issued($request);
        abort_unless((clone $issued)->whereKey($invoice->id)->exists(), 404);

        $customer = trim($invoice->customer_name);
        abort_if($customer === '', 404);
        $outstanding = $request->boolean('outstanding');
        $invoices = $issued->where('branch', $invoice->branch)
            ->whereRaw('LOWER(TRIM(customer_name)) = LOWER(?)', [$customer])
            ->with(['lineItems', 'payments' => fn ($payments) => $payments->active()])
            ->orderBy('invoice_date')->orderBy('id')->get();
        $statement = new ClientStatement($invoices, $customer, $invoice->branch, $outstanding);

        return response()->view('invoices.statement', compact(
            'invoice', 'customer', 'staff', 'statement', 'outstanding'
        ))->header('Cache-Control', 'private, no-store');
    }
}
