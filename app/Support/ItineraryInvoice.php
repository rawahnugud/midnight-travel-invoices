<?php

namespace App\Support;

final class ItineraryInvoice
{
    public static function draft(array $trip, string $date, string $currency, string $itemName): object
    {
        $solo = count($trip['passengers']) === 1;
        $items = [];
        foreach ($trip['passengers'] as $person) {
            // A connection is part of the same journey. Price once per passenger.
            $details = [$person['name'], 'PNR '.$trip['pnr']];
            if (!empty($person['ticket'])) {
                $details[] = $person['ticket'];
            }
            foreach ($trip['segments'] as $leg) {
                $flight = $leg['airline'].' '.$leg['flight'].' · '.$leg['from'].' → '.$leg['to'].' · '.$leg['dep'];
                if ($solo && !empty($leg['legTicket']) && $leg['legTicket'] !== ($person['ticket'] ?? null)) {
                    $flight .= ' · '.$leg['legTicket'];
                }
                $details[] = $flight;
            }
            $items[] = (object) [
                'item_name' => $itemName, 'description' => implode(' | ', $details),
                'quantity' => 1, 'unit_price' => null,
            ];
        }

        return (object) [
            'invoice_date' => $date, 'due_date' => $date, 'currency' => $currency,
            'tax_rate' => 0, 'discount_amount' => 0, 'items' => $items,
            'customer_name' => $solo ? $trip['passengers'][0]['name'] : '',
        ];
    }
}
