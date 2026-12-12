<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * INR money in integer paise. Never floats. API serialises as decimal string.
 */
final class Money
{
    public static function paise(int|string $paise): int
    {
        if (is_string($paise)) {
            if (! preg_match('/^-?\d+$/', $paise)) {
                throw new InvalidArgumentException('Amount must be integer paise');
            }
            $paise = (int) $paise;
        }

        return $paise;
    }

    /** Rupees decimal string -> paise. "1,24,00,000.50" or "12400000.5" */
    public static function fromRupees(string $rupees): int
    {
        $clean = str_replace([',', ' '], '', trim($rupees));
        if (! preg_match('/^-?\d+(\.\d{1,2})?$/', $clean)) {
            throw new InvalidArgumentException('Invalid rupee amount');
        }
        $neg = str_starts_with($clean, '-');
        $clean = ltrim($clean, '-');
        [$whole, $frac] = array_pad(explode('.', $clean), 2, '0');
        $frac = str_pad($frac, 2, '0');
        $paise = (int) $whole * 100 + (int) substr($frac, 0, 2);

        return $neg ? -$paise : $paise;
    }

    /** Indian-format rupees for display: 12,40,000.00 */
    public static function format(int $paise, bool $withSymbol = true): string
    {
        $neg = $paise < 0;
        $paise = abs($paise);
        $rupees = intdiv($paise, 100);
        $frac = str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);

        $str = (string) $rupees;
        if (strlen($str) > 3) {
            $last3 = substr($str, -3);
            $rest = substr($str, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $str = $rest.','.$last3;
        }

        return ($neg ? '-' : '').($withSymbol ? '₹' : '').$str.'.'.$frac;
    }

    /** Compact crore display: ₹2.24 Cr / ₹45.0 L / ₹12,400 */
    public static function compact(int $paise): string
    {
        $neg = $paise < 0 ? '-' : '';
        $abs = abs($paise);
        if ($abs >= 10000000 * 100) {
            return $neg.'₹'.number_format($abs / 100 / 10000000, 2).' Cr';
        }
        if ($abs >= 100000 * 100) {
            return $neg.'₹'.number_format($abs / 100 / 100000, 1).' L';
        }

        return $neg.self::format($abs);
    }

    public static function words(int $paise): string
    {
        $rupees = intdiv(abs($paise), 100);
        if ($rupees === 0) {
            return 'Zero Rupees Only';
        }
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $two = function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }

            return trim($tens[intdiv($n, 10)].' '.$ones[$n % 10]);
        };
        $three = function (int $n) use ($two, $ones): string {
            $out = '';
            if ($n >= 100) {
                $out .= $ones[intdiv($n, 100)].' Hundred ';
                $n %= 100;
            }

            return trim($out.$two($n));
        };
        $parts = [];
        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand']] as [$div, $label]) {
            if ($rupees >= $div) {
                $parts[] = $three(intdiv($rupees, $div) % ($div === 10000000 ? 100 : 100)).' '.$label;
                $rupees %= $div;
            }
        }
        if ($rupees > 0) {
            $parts[] = $three($rupees);
        }

        return trim(implode(' ', array_filter($parts))).' Rupees Only';
    }
}
