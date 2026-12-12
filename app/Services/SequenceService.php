<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Atomic per-tenant sequential numbering (booking numbers, receipts) via row lock. */
class SequenceService
{
    public function next(string $name, string $prefix = '', string $scopeKey = ''): string
    {
        $tenantId = app(TenantContext::class)->requireTenantId();

        $value = DB::transaction(function () use ($name, $tenantId, $scopeKey) {
            $row = DB::table('sequences')->where('tenant_id', $tenantId)->where('name', $name)->where('scope_key', $scopeKey)->lockForUpdate()->first();
            if (! $row) {
                DB::table('sequences')->insert([
                    'tenant_id' => $tenantId,
                    'name' => $name,
                    'scope_key' => $scopeKey,
                    'year' => 0,
                    'value' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $row = DB::table('sequences')->where('tenant_id', $tenantId)->where('name', $name)->where('scope_key', $scopeKey)->lockForUpdate()->first();
            }
            $next = $row->value + 1;
            DB::table('sequences')->where('id', $row->id)->update(['value' => $next, 'updated_at' => now()]);

            return $next;
        });

        return $prefix.str_pad((string) $value, 5, '0', STR_PAD_LEFT);
    }
}
