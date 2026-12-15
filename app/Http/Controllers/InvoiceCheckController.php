<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceCheckController extends Controller
{
    public function __invoke(Request $request)
    {
        $admin = $request->user()->isAdmin();
        $filters = ['all', 'public', 'warnings', 'team', 'automatic', 'unseen'];
        $filter = in_array($request->query('filter'), $filters, true) ? $request->query('filter') : 'all';
        $q = is_string($request->query('q')) ? trim(mb_substr($request->query('q'), 0, 255)) : '';
        $id = max(0, (int) $request->query('invoice'));
        $date = is_string($request->query('date')) ? $request->query('date') : '';
        $zone = 'Africa/Khartoum';
        $checks = DB::table('invoice_checks as c');
        if (validator(['day' => $date], ['day' => 'required|date_format:Y-m-d'])->passes()) {
            $start = Carbon::createFromFormat('!Y-m-d', $date, $zone);
            $checks->where('c.checked_at', '>=', $start->copy()->utc())
                ->where('c.checked_at', '<', $start->copy()->addDay()->utc());
        } else {
            $date = '';
        }

        if ($filter === 'unseen') {
            $rows = Invoice::listed()->where('invoices.status', '!=', 'draft')
                ->whereNotIn('invoices.id', $checks->select('c.invoice_id')->where('c.kind', 'public'))
                ->select('invoices.id as invoice_id', 'invoice_number', 'customer_name', 'status as result', 'invoice_date')
                ->orderByDesc('invoices.id');
        } else {
            $rows = $checks->leftJoin('invoices', 'invoices.id', '=', 'c.invoice_id')
                ->select('c.invoice_id', 'c.checked_at', 'c.result', 'c.kind', 'invoices.invoice_number', 'invoices.customer_name')
                ->orderByDesc('c.checked_at')->orderByDesc('c.id');
            if ($admin) {
                $rows->leftJoin('users', 'users.id', '=', 'c.user_id')
                    ->addSelect('users.username', 'c.client', 'c.language', 'c.network');
            }
            if ($filter === 'warnings') {
                $rows->whereIn('c.result', ['cancelled', 'missing']);
            } elseif ($filter !== 'all') {
                $rows->where('c.kind', $filter);
            }
        }
        $key = $filter === 'unseen' ? 'invoices.id' : 'c.invoice_id';
        // Apply ownership before search, counts and pagination, including the no-visits report.
        if (!$admin) {
            $rows->whereIn($key, Invoice::listed()->where('created_by', $request->user()->id)->select('id'));
        }
        if ($id > 0) {
            $rows->where($key, $id);
        }
        if ($q !== '') {
            $rows->where(function ($query) use ($q, $key) {
                $query->where('invoices.invoice_number', 'like', "%{$q}%")
                    ->orWhere('invoices.customer_name', 'like', "%{$q}%");
                if (ctype_digit($q)) {
                    $query->orWhere($key, $q);
                }
            });
        }
        $rows = $rows->paginate(25)->withQueryString();

        return response()->view('invoices.checks', compact('rows', 'filters', 'filter', 'q', 'id', 'date', 'zone'))
            ->header('Cache-Control', 'private, no-store');
    }
}
