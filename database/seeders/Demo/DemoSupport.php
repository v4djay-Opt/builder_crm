<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Carbon\CarbonImmutable;

/**
 * Deterministic demo data utilities: stable UUIDs from business keys and a
 * reseedable RNG. Never use random uuid() or fake emails/phones of real people.
 */
class DemoSupport
{
    /** Deterministic UUID (v4-shaped) from a stable business key. */
    public static function uuid(string $key): string
    {
        $hex = md5('buildercrm-demo:'.$key);

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-4'.substr($hex, 13, 3).'-'.dechex(8 + (hexdec(substr($hex, 16, 1)) % 4)).substr($hex, 17, 3).'-'.substr($hex, 20, 12);
    }

    /** Fixed demo clock: config DEMO_SEED_DATE at 10:30 IST == 05:00 UTC. */
    public static function clock(): CarbonImmutable
    {
        return CarbonImmutable::parse(env('DEMO_SEED_DATE', '2026-06-15').' 10:30:00', 'Asia/Kolkata')->utc();
    }

    /** Deterministic RNG stream. Reseed per logical batch for stable output. */
    public static function seedRng(int $seed): void
    {
        mt_srand($seed);
    }

    public static function int(int $min, int $max): int
    {
        return mt_rand($min, $max);
    }

    public static function pick(array $items): mixed
    {
        return $items[mt_rand(0, count($items) - 1)];
    }

    /** Deterministic non-dialable demo phone: +91 9XXX ranges reserved for fiction; use 7000 series with fixed prefix. */
    public static function phone(int $index): string
    {
        return '+917000'.str_pad((string) $index, 6, '0', STR_PAD_LEFT);
    }

    public static function email(string $prefix, int $index): string
    {
        return $prefix.str_pad((string) $index, 3, '0', STR_PAD_LEFT).'@example.test';
    }
}
