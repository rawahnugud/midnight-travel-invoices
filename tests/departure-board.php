<?php

require_once __DIR__.'/../app/Support/DepartureBoard.php';

use App\Support\DepartureBoard;

$board = new DepartureBoard(new DateTimeImmutable('2026-12-19T20:00:00Z'));
$leg = ['from'=>'Port Sudan (PZU)', 'to'=>'Khartoum (KRT)', 'dep'=>'19 Dec 26 23:00',
    'arr'=>'20 Dec 26 00:15', 'flight'=>'J4 321', 'airline'=>'Badr'];
$trip = ['pnr'=>'TEST12', 'segments'=>[$leg], 'passengers'=>[['name'=>'One','ticket'=>'0001234567890'],['name'=>'Two']]];
$record = (object)['id'=>1,'user_id'=>2,'username'=>'Agent'];
$board->add($record, $trip, ['1-0-0'=>true]);
$record->id=2;
$trip['segments'][0]['dep']='20-Dec-2026 10:15';
$board->add($record, $trip, []);
$board->add($record, $trip, []);
$rows=$board->rows();
if (count($rows)!==4 || !$rows[0]['checked'] || $rows[1]['checked'] || !$rows[2]['conflict']
    || $rows[0]['day']!==0 || $rows[2]['day']!==1 || !$rows[3]['rolling']) {
    throw new RuntimeException('Schedule grouping or passenger status failed');
}
$trip['segments'][0]['dep']='22 Dec 26 22:00';
$board->add($record, $trip, []);
$trip['segments'][0]['dep']='31 Feb 26 12:00';
$board->add($record, $trip, []);
if(count($board->rows())!==4 || $board->unreadable!==1) throw new RuntimeException('Invalid date or rolling window');
$trip['segments'][0]['dep']='22 Dec 26 21:59';
$board->add($record, $trip, []);
if(count($board->rows())!==6) throw new RuntimeException('72 hour window');
echo "Departure checks passed\n";
