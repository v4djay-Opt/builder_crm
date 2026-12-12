<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use RuntimeException;

/**
 * Per-request/job tenant context. Tenant-scoped queries fail closed when no
 * context is set; jobs and console commands must call forMembership()/forTenant()
 * explicitly. Never populated from request input.
 */
class TenantContext
{
    private ?Tenant $tenant = null;

    private ?Membership $membership = null;

    private ?User $user = null;

    private bool $unscoped = false;

    public function set(?Tenant $tenant, ?Membership $membership = null, ?User $user = null): void
    {
        $this->tenant = $tenant;
        $this->membership = $membership;
        $this->user = $user;
    }

    public function forget(): void
    {
        $this->tenant = null;
        $this->membership = null;
        $this->user = null;
        $this->unscoped = false;
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function tenantId(): ?string
    {
        return $this->tenant?->id;
    }

    public function membership(): ?Membership
    {
        return $this->membership;
    }

    public function user(): ?User
    {
        return $this->user;
    }

    public function requireTenantId(): string
    {
        if ($this->unscoped) {
            throw new RuntimeException('Tenant context explicitly unscoped; scoped query forbidden');
        }
        if (! $this->tenant) {
            throw new RuntimeException('No tenant context: tenant-scoped query refused (fail closed)');
        }

        return $this->tenant->id;
    }

    /** Narrow audited infrastructure escape hatch: only usable in console with explicit opt-in. */
    public function runUnscoped(callable $callback): mixed
    {
        $this->unscoped = true;
        try {
            return $callback();
        } finally {
            $this->unscoped = false;
        }
    }

    public function forMembership(Membership $membership): void
    {
        $membership->loadMissing('tenant', 'user');
        $this->set($membership->tenant, $membership, $membership->user);
    }

    public function forTenant(Tenant $tenant): void
    {
        $this->set($tenant, null, null);
    }
}
