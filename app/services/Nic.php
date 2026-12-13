<?php
namespace Services;

final class Nic
{
    public const MIN_AGE = 15;

    public const EARLIEST_YEAR = 1900;

    public static function normalize(string $nic): string
    {
        return strtoupper(preg_replace('/\s+/', '', $nic));
    }

    public static function problem(string $nic): ?string
    {
        $year = self::yearOf(self::normalize($nic));

        if ($year === null) {
            return 'Enter a 12-digit NIC (for example 200439808581) or an old 9-digit NIC '
                 . 'ending in V or X (for example 578806928V).';
        }

        $latest = (int) date('Y') - self::MIN_AGE;
        if ($year < self::EARLIEST_YEAR || $year > $latest) {
            $part = strlen(self::normalize($nic)) === 12
                ? 'The first four digits of a 12-digit NIC are the birth year'
                : 'The first two digits of an old NIC are the birth year';
            return "{$part} - {$year} is not possible. A NIC holder is born between "
                 . self::EARLIEST_YEAR . " and {$latest}.";
        }

        return null;
    }

    public static function birthYear(string $nic): ?int
    {
        return self::problem($nic) === null ? self::yearOf(self::normalize($nic)) : null;
    }

    private static function yearOf(string $nic): ?int
    {
        if (preg_match('/^\d{12}$/', $nic)) {
            return (int) substr($nic, 0, 4);
        }
        if (preg_match('/^\d{9}[VX]$/', $nic)) {
            return 1900 + (int) substr($nic, 0, 2);
        }
        return null;
    }
}
