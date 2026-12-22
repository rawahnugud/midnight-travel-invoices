<?php
use App\Support\ItineraryInvoice;

require_once __DIR__.'/../app/Support/ItineraryInvoice.php';

$example = [
    'pnr' => 'ABC123',
    'passengers' => [['name' => 'TEST ONE', 'passport' => 'TEST999', 'ticket' => '0001234567890']],
    'segments' => [
        ['airline' => 'Example', 'flight' => 'XX123', 'dep' => '10 Jan 27 07:00', 'from' => 'CAI', 'to' => 'PZU'],
        ['airline' => 'Example', 'flight' => 'XX456', 'dep' => '10 Jan 27 12:00', 'from' => 'PZU', 'to' => 'KSL', 'legTicket' => '0001234567891'],
    ],
];
$draft = ItineraryInvoice::draft($example, '2026-12-22', 'USD', 'Flight ticket');
if (count($draft->items) !== 1 || $draft->customer_name !== 'TEST ONE' || $draft->items[0]->unit_price !== null
    || str_contains(json_encode($draft), 'TEST999')) {
    throw new RuntimeException('Unexpected itinerary billing data');
}
foreach (['TEST ONE', 'ABC123', '0001234567890', '0001234567891', 'XX123', 'XX456', 'KSL'] as $token) {
    if (!str_contains($draft->items[0]->description, $token)) {
        throw new RuntimeException('Missing ticket detail');
    }
}
$example['passengers'][] = ['name' => 'TEST TWO'];
$draft = ItineraryInvoice::draft($example, '2026-12-22', 'SDG', 'تذكرة طيران');
if ($draft->customer_name !== '' || count($draft->items) !== 2
    || str_contains($draft->items[1]->description, '000123456789')
    || !str_contains($draft->items[1]->description, 'TEST TWO')) {
    throw new RuntimeException('Unexpected group billing data');
}
