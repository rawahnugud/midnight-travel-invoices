<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\ClientStatement;
use Illuminate\Http\Request;

class ClientStatementController extends Controller
{
    public function __invoke(Request $request, Invoice $invoice)
    {
        $user = $request->user();
        $staff = $user->isStaff();
        abort_unless($staff || $user->isAdmin() || $user->isViewer(), 403);
        $issued = Invoice::listed()->whereIn('status', ['pending', 'paid']);
        if ($staff) {
            $issued->where('created_by', $user->id);
        }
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
