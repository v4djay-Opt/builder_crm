<?php

declare(strict_types=1);

namespace App\Domain\Leads;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;

/** Indian phone normalization to E.164 via libphonenumber. */
class PhoneNumber
{
    public static function normalize(?string $raw, string $defaultRegion = 'IN'): ?string
    {
        if (! $raw || trim($raw) === '') {
            return null;
        }
        $util = PhoneNumberUtil::getInstance();
        try {
            $number = $util->parse(trim($raw), $defaultRegion);
            if (! $util->isValidNumber($number)) {
                return null;
            }

            return $util->format($number, \libphonenumber\PhoneNumberFormat::E164);
        } catch (NumberParseException) {
            return null;
        }
    }
}
