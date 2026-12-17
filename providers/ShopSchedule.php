<?php

namespace App\Providers;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class ShopSchedule
{
    public const DAYS = [1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

    public static function timezones(): array
    {
        return DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, 'CA');
    }

    public static function defaultTimezone(string $province): string
    {
        return ['QC'=>'America/Toronto', 'ON'=>'America/Toronto', 'AB'=>'America/Edmonton',
            'BC'=>'America/Vancouver', 'MB'=>'America/Winnipeg', 'SK'=>'America/Regina',
            'NB'=>'America/Moncton', 'NS'=>'America/Halifax', 'PE'=>'America/Halifax',
            'NL'=>'America/St_Johns', 'NT'=>'America/Yellowknife', 'NU'=>'America/Iqaluit',
            'YT'=>'America/Whitehorse'][strtoupper($province)] ?? 'America/Toronto';
    }

    public static function zone(?string $name): ?DateTimeZone
    {
        return $name !== null && in_array($name, self::timezones(), true) ? new DateTimeZone($name) : null;
    }

    /** Les créneaux d'un même jour ne doivent pas se chevaucher. */
    public static function normalizeHours(mixed $value): array
    {
        if (!is_array($value) || count($value) > 7) throw new InvalidArgumentException('Horaires invalides.');
        $result = [];
        foreach ($value as $day => $periods) {
            if (!isset(self::DAYS[$day]) || !is_array($periods) || count($periods) > 10) {
                throw new InvalidArgumentException('Jour ou nombre de créneaux invalide.');
            }
            $daily = [];
            foreach ($periods as $period) {
                $open = is_array($period) ? ($period['open'] ?? null) : null;
                $close = is_array($period) ? ($period['close'] ?? null) : null;
                if ($open === '' && $close === '') continue;
                if (!is_string($open) || !is_string($close)
                    || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $open)
                    || !preg_match('/\A(?:(?:[01]\d|2[0-3]):[0-5]\d|24:00)\z/', $close)
                    || $open >= $close) {
                    throw new InvalidArgumentException('Vérifie les heures du ' . strtolower(self::DAYS[$day]) . ' (fermeture après ouverture).');
                }
                $daily[] = ['day_of_week' => (int) $day, 'opens_at' => $open . ':00', 'closes_at' => $close . ':00'];
            }
            usort($daily, fn(array $a, array $b) => $a['opens_at'] <=> $b['opens_at']);
            $end = null;
            foreach ($daily as $period) {
                if ($end !== null && $period['opens_at'] < $end) throw new InvalidArgumentException('Deux créneaux se chevauchent le ' . strtolower(self::DAYS[$day]) . '.');
                $end = $period['closes_at'];
                $result[] = $period;
            }
        }
        return $result;
    }

    public static function grouped(array $hours): array
    {
        $days = array_fill_keys(array_keys(self::DAYS), []);
        foreach ($hours as $period) {
            $days[(int) $period['day_of_week']][] = $period;
        }
        return $days;
    }

    private static function within(array $grouped, DateTimeImmutable $local): bool
    {
        $time = $local->format('H:i:s');
        foreach ($grouped[(int) $local->format('N')] ?? [] as $period) {
            if ($time >= $period['opens_at'] && $time < $period['closes_at']) return true;
        }
        return false;
    }

    /** null : horaires inconnus ; false : fermé selon l'horaire hebdomadaire. */
    public static function isOpen(array $hours, ?string $timezone, ?DateTimeImmutable $now = null): ?bool
    {
        $zone = self::zone($timezone);
        if (!$hours || !$zone) return null;
        return self::within(self::grouped($hours), ($now ?? new DateTimeImmutable('now'))->setTimezone($zone));
    }

    /** Créneaux de retrait toutes les 30 minutes, sur les 7 prochains jours, à au moins 15 minutes. */
    public static function pickupSlots(array $hours, ?string $timezone, ?DateTimeImmutable $now = null): array
    {
        $zone = self::zone($timezone);
        if (!$hours || !$zone) return [];
        $utc = new DateTimeZone('UTC');
        $now = ($now ?? new DateTimeImmutable('now'))->setTimezone($utc);
        $earliest = $now->getTimestamp() + 15 * 60;
        $start = intdiv($earliest + 1799, 1800) * 1800;
        $end = $now->modify('+7 days')->getTimestamp();
        $grouped = self::grouped($hours);
        $slots = [];
        for ($time = $start; $time <= $end; $time += 1800) {
            $instant = (new DateTimeImmutable('@' . $time))->setTimezone($utc);
            $local = $instant->setTimezone($zone);
            if (!self::within($grouped, $local)) continue;
            $slots[] = [
                'value' => $instant->format('Y-m-d H:i:s'),
                'day' => self::DAYS[(int) $local->format('N')] . ' ' . $local->format('d/m'),
                'label' => $local->format('H\hi T'),
            ];
        }
        return $slots;
    }

    public static function validatePickup(mixed $requested, array $hours, ?string $timezone): ?string
    {
        if ($requested === '') return null;
        if (is_string($requested)) {
            foreach (self::pickupSlots($hours, $timezone) as $slot) {
                if ($slot['value'] === $requested) return $requested;
            }
        }
        throw new InvalidArgumentException('Ce créneau de retrait n’est plus disponible. Choisis-en un autre.');
    }
}
