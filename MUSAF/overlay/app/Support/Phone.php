<?php
namespace App\Support;

final class Phone
{
    /** Ne garde que les 9 derniers chiffres (0891234567, +243891234567 et 891234567 deviennent identiques). */
    public static function normalize(?string $phone): string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);
        return substr($d, -9);
    }

    public static function same(?string $a, ?string $b): bool
    {
        $a = self::normalize($a);
        return $a !== '' && $a === self::normalize($b);
    }

    public static function international(?string $phone): string
    {
        return '+243' . self::normalize($phone);
    }
}
