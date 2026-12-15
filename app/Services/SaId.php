<?php
declare(strict_types=1);

namespace App\Services;

/** South African ID number validation: 13 digits, valid birth date, Luhn check digit. */
final class SaId
{
    /** @return string|null Date of birth (Y-m-d) when the number is valid, otherwise null. */
    public static function dateOfBirth(string $id): ?string
    {
        if (!preg_match('/^\d{13}$/', $id)) {
            return null;
        }
        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $d = (int) $id[12 - $i];
            if ($i % 2 === 1) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
        }
        if ($sum % 10 !== 0) {
            return null;
        }
        $yy = (int) substr($id, 0, 2);
        $mm = (int) substr($id, 2, 2);
        $dd = (int) substr($id, 4, 2);
        $year = $yy > (int) date('y') ? 1900 + $yy : 2000 + $yy;
        return checkdate($mm, $dd, $year) ? sprintf('%04d-%02d-%02d', $year, $mm, $dd) : null;
    }
}
