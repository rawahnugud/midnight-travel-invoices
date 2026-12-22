<?php
use App\Support\ClientStatement;

require_once __DIR__.'/../app/Support/ClientStatement.php';

function exampleInvoice($status, $currency, $total, $balance, $name = ' Client ', $branch = null)
{
    $invoice = new class {
        public $invoice_number = 'INV-1', $invoice_date, $branch, $customer_name, $currency, $status, $total, $balance;
        public function outstandingAmount() { return $this->balance; }
    };
    $invoice->invoice_date = new DateTimeImmutable('2026-12-22');
    $invoice->status = $status;
    $invoice->currency = $currency;
    $invoice->branch = $branch;
    $invoice->customer_name = $name;
    $invoice->total = $total;
    $invoice->balance = $balance;
    return $invoice;
}
$examples = [
    exampleInvoice('pending', 'USD', 120.10, 20.07),
    exampleInvoice('paid', 'USD', 40, 0),
    exampleInvoice('pending', 'SDG', 2300000, 2300000),
    exampleInvoice('pending', 'USD', 0.03, 0.03),
    exampleInvoice('cancelled', 'USD', 70, 70),
    exampleInvoice('draft', 'USD', 80, 80),
    exampleInvoice('pending', 'USD', 90, 90, 'Cliént'),
    exampleInvoice('pending', 'USD', 95, 95, 'Client', 'AE'),
];
foreach ([false, true] as $onlyDue) {
    $result = new ClientStatement($examples, 'client', null, $onlyDue);
    if (count($result->rows) !== ($onlyDue ? 3 : 4) || $result->rows[0]->paid !== 10003
        || $result->totals !== ['SDG' => 230000000, 'USD' => 2010]) {
        throw new RuntimeException('Incorrect statement scope or amounts');
    }
}

$manual = new ClientStatement([$examples[0], $examples[6], $examples[4], $examples[7]], null, null, false);
if (count($manual->rows) !== 2 || $manual->rows[1]->customer !== 'Cliént'
    || $manual->totals !== ['USD' => 11007]) {
    throw new RuntimeException('Manual selection lost a name or included an ineligible invoice');
}
