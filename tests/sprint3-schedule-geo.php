<?php

require __DIR__ . '/../providers/Validator.php';
require __DIR__ . '/../providers/AdminFilters.php';
require __DIR__ . '/../providers/Geo.php';
require __DIR__ . '/../providers/ShopSchedule.php';

use App\Providers\AdminFilters;
use App\Providers\Geo;
use App\Providers\ShopSchedule;

function check(bool $result, string $message): void
{
    if (!$result) throw new RuntimeException($message);
}

$hours = ShopSchedule::normalizeHours([1 => [
    ['open' => '09:00', 'close' => '12:00'],
    ['open' => '13:00', 'close' => '18:00'],
]]);
$zone = 'America/Toronto';
$now = new DateTimeImmutable('2026-12-14 14:05:00', new DateTimeZone('UTC'));
check(ShopSchedule::isOpen($hours, $zone, $now) === true, 'Ouverte lundi 9h05');
check(ShopSchedule::isOpen($hours, $zone, $now->modify('+3 hours')) === false, 'Fermée pendant la pause');
$slots = ShopSchedule::pickupSlots($hours, $zone, $now);
check($slots[0]['value'] === '2026-12-14 14:30:00', 'Premier retrait dans les limites');
check(!in_array('2026-12-14 17:00:00', array_column($slots, 'value'), true), 'Aucun retrait pendant la pause');
check(ShopSchedule::validatePickup('', $hours, $zone) === null, 'Retrait dès que possible');
foreach ([
    fn() => ShopSchedule::normalizeHours([1 => [['open'=>'10:00','close'=>'12:00'], ['open'=>'11:00','close'=>'15:00']]]),
    fn() => ShopSchedule::validatePickup('2000-01-01 00:00:00', $hours, $zone),
    fn() => Geo::coordinate('91', 90),
] as $invalid) {
    try { $invalid(); throw new RuntimeException('Entrée invalide acceptée.'); }
    catch (InvalidArgumentException $expected) {}
}
check(abs(Geo::distance(0, 0, 0, 1) - 111.195) < 0.01, 'Distance en kilomètres');
check(AdminFilters::pagination(1001, 90)['page'] === 41, 'Pagination bornée');
check(AdminFilters::normalize(['role' => ['owner'], 'page' => '-1'])['page'] === 1, 'Filtres malformés');
check(Geo::cityCoordinates('Montréal', 'QC') === [45.5017, -73.5673], 'Montréal détectée sans GPS manuel');
check(Geo::cityCoordinates('Montréal', 'ON') === null, 'Province vérifiée');
check(ShopSchedule::defaultTimezone('QC') === 'America/Toronto', 'Fuseau automatique au Québec');
check(ShopSchedule::defaultTimezone('BC') === 'America/Vancouver', 'Fuseau automatique en Colombie-Britannique');
echo "OK — horaires, géolocalisation et pagination\n";
