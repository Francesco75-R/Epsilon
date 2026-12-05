<?php

namespace App\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

class Telephone
{
    public const PAYS = [
        'TG' => 'Togo', 'BJ' => 'Bénin', 'BF' => 'Burkina Faso', 'CI' => 'Côte d’Ivoire', 'GH' => 'Ghana',
        'NG' => 'Nigeria', 'NE' => 'Niger', 'ML' => 'Mali', 'SN' => 'Sénégal', 'GN' => 'Guinée',
        'CM' => 'Cameroun', 'GA' => 'Gabon', 'CD' => 'RD Congo', 'CG' => 'Congo',
        'FR' => 'France', 'BE' => 'Belgique', 'CH' => 'Suisse', 'DE' => 'Allemagne', 'ES' => 'Espagne',
        'IT' => 'Italie', 'GB' => 'Royaume-Uni', 'US' => 'États-Unis', 'CA' => 'Canada', 'CN' => 'Chine',
    ];

    public static function dial(string $iso): string
    {
        return (string) PhoneNumberUtil::getInstance()->getCountryCodeForRegion($iso);
    }

    public static function exemple(string $iso): string
    {
        $util = PhoneNumberUtil::getInstance();
        $n = $util->getExampleNumberForType($iso, PhoneNumberType::MOBILE);
        return $n ? $util->format($n, PhoneNumberFormat::NATIONAL) : '';
    }

    public static function e164(?string $iso, ?string $numero): ?string
    {
        $iso = strtoupper((string) $iso);
        $chiffres = preg_replace('/\D+/', '', (string) $numero);
        if (! isset(self::PAYS[$iso]) || $chiffres === '') {
            return null;
        }
        $util = PhoneNumberUtil::getInstance();
        try {
            $n = $util->parse($chiffres, $iso);
        } catch (NumberParseException $e) {
            return null;
        }
        return $util->isValidNumberForRegion($n, $iso) ? $util->format($n, PhoneNumberFormat::E164) : null;
    }

    public static function whatsappUrl(?string $e164, ?string $message = null): ?string
    {
        if (! $e164 || ! preg_match('/^\+[1-9]\d{6,14}$/', $e164)) {
            return null;
        }
        $url = 'https://wa.me/' . ltrim($e164, '+');
        return $message ? $url . '?text=' . rawurlencode($message) : $url;
    }

    public static function masque(?string $e164): string
    {
        return $e164 ? preg_replace('/^(\+\d{1,3})\d*(\d{4})$/', '$1 •••• $2', $e164) : '';
    }

    public static function paysPourE164(?string $e164): ?string
    {
        if (! $e164 || ! str_starts_with($e164, '+')) {
            return null;
        }
        $util = PhoneNumberUtil::getInstance();
        try {
            $n = $util->parse($e164, 'TG');
            foreach (array_keys(self::PAYS) as $iso) {
                if ($util->isValidNumberForRegion($n, $iso)) {
                    return $iso;
                }
            }
        } catch (NumberParseException $e) {
        }
        return null;
    }

    public static function numeroNational(?string $e164, ?string $iso = null): string
    {
        if (! $e164) {
            return '';
        }
        $iso = $iso ?: self::paysPourE164($e164);
        if (! $iso) {
            return '';
        }
        $util = PhoneNumberUtil::getInstance();
        try {
            $n = $util->parse($e164, $iso);
            return $util->format($n, PhoneNumberFormat::NATIONAL);
        } catch (NumberParseException $e) {
            return '';
        }
    }
}
