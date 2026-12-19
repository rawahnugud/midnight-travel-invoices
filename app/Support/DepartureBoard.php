<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;

final class DepartureBoard
{
    private const ZONES = [
        'PZU'=>'Africa/Khartoum', 'KRT'=>'Africa/Khartoum', 'KSL'=>'Africa/Khartoum', 'EBD'=>'Africa/Khartoum',
        'CAI'=>'Africa/Cairo', 'SPX'=>'Africa/Cairo', 'ADD'=>'Africa/Addis_Ababa', 'NBO'=>'Africa/Nairobi',
        'JUB'=>'Africa/Juba', 'EBB'=>'Africa/Kampala', 'ASM'=>'Africa/Asmara', 'DOH'=>'Asia/Qatar',
        'JED'=>'Asia/Riyadh', 'RUH'=>'Asia/Riyadh', 'MED'=>'Asia/Riyadh', 'DMM'=>'Asia/Riyadh',
        'DXB'=>'Asia/Dubai', 'SHJ'=>'Asia/Dubai', 'AUH'=>'Asia/Dubai', 'MCT'=>'Asia/Muscat', 'IST'=>'Europe/Istanbul',
    ];

    private array $rows = [];
    private array $versions = [];
    public int $unreadable = 0;

    public function __construct(private DateTimeImmutable $now) {}

    private function airport(string $value): string
    {
        if (preg_match('/(?:^|\\()([A-Z]{3})\\)?$/i', trim($value), $matches)) {
            return strtoupper($matches[1]);
        }
        return $value;
    }

    public function add(object $record, array $trip, array $checked): void
    {
        foreach ($trip['segments'] as $legIndex => $leg) {
            $from = $this->airport($leg['from']);
            $to = $this->airport($leg['to']);
            $known = isset(self::ZONES[$from]);
            $zone = new DateTimeZone(self::ZONES[$from] ?? 'Africa/Khartoum');
            $stamp = preg_replace('~[-/\\s]+~', ' ', trim($leg['dep']));
            if (!preg_match('/^(\\d{1,2}) ([A-Za-z]{3}) (\\d{4}|\\d{2}) (\\d{1,2}):(\\d{2})$/D', $stamp, $parts)) {
                $this->unreadable++;
                continue;
            }
            $format = strlen($parts[3]) === 2 ? '!j M y G:i' : '!j M Y G:i';
            $dep = DateTimeImmutable::createFromFormat($format, $stamp, $zone);
            if (!$dep || (DateTimeImmutable::getLastErrors()['warning_count'] ?? 0) || $dep->format('H:i') !== sprintf('%02d:%s', $parts[4], $parts[5])) {
                $this->unreadable++;
                continue;
            }
            $today = $this->now->setTimezone($zone)->setTime(0, 0);
            $day = (int) $today->diff($dep->setTime(0, 0))->format('%r%a');
            $seconds = $dep->getTimestamp() - $this->now->getTimestamp();
            $rolling = $known && $seconds >= 0 && $seconds < 72*3600;
            $flight = strtoupper(preg_replace('/\\s+/', '', $leg['flight']));
            foreach ($trip['passengers'] as $personIndex => $person) {
                $ticket = str_replace('-', '', $leg['legTicket'] ?? $person['ticket'] ?? '');
                $identity = [$record->user_id, $trip['pnr'], $ticket ?: $person['name']];
                $key = json_encode([...$identity, $from, $to, $legIndex], JSON_THROW_ON_ERROR);
                $version = $flight.'|'.$dep->getTimestamp().'|'.$leg['arr'];
                $this->versions[$key][$version] = true;
                if (!$rolling && $day !== 0 && $day !== 1) {
                    continue;
                }
                $id = $record->id.'-'.$legIndex.'-'.$personIndex;
                $this->rows[$key][$version] = [
                    'id'=>$id, 'record'=>$record->id, 'agent'=>$record->username,
                    'name'=>$person['name'], 'pnr'=>$trip['pnr'], 'ticket'=>$ticket,
                    'from'=>$from, 'to'=>$to, 'flight'=>$flight, 'airline'=>$leg['airline'],
                    'time'=>$dep->format('H:i'), 'date'=>$dep->format('Y-m-d'), 'sort'=>$dep->getTimestamp(),
                    'known'=>$known, 'day'=>$day, 'rolling'=>$rolling, 'report'=>$leg['report'] ?? '',
                    'checked'=>isset($checked[$id]),
                ];
            }
        }
    }

    public function rows(): array
    {
        $flat = [];
        foreach ($this->rows as $key => $versions) {
            foreach ($versions as $row) {
                $flat[] = $row + ['conflict'=>count($this->versions[$key])>1];
            }
        }
        usort($flat, fn ($a, $b) => $a['sort'] <=> $b['sort']);
        return $flat;
    }
}
