<?php

namespace App\Support;

final class ClientStatement
{
    public array $rows = [];
    public array $totals = [];

    // The caller restricts the query to invoices visible to the current user.
    public function __construct(iterable $invoices, ?string $customer, ?string $branch, bool $outstanding)
    {
        // A null name is reserved for a manually selected list of authorised IDs.
        $name = $customer === null ? null : mb_strtolower(trim($customer));
        foreach ($invoices as $row) {
            // Some database collations ignore accents. Require a matching name here too.
            if ($row->branch !== $branch || ($name !== null && mb_strtolower(trim($row->customer_name)) !== $name)
                || !in_array($row->status, ['pending', 'paid'], true)) {
                continue;
            }
            $currency = $row->currency ?? 'USD';
            $total = (int) round($row->total * 100);
            $due = (int) round($row->outstandingAmount() * 100);
            $this->totals[$currency] = ($this->totals[$currency] ?? 0) + $due;
            if (!$outstanding || $due > 0) {
                $this->rows[] = (object) [
                    'customer' => $row->customer_name, 'number' => $row->invoice_number, 'date' => $row->invoice_date,
                    'currency' => $currency, 'total' => $total, 'paid' => $total - $due, 'due' => $due,
                ];
            }
        }
        ksort($this->totals);
    }
}
