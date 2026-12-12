<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Unit;
use App\Support\TenantContext;

/**
 * Tenant + permission scoped global search. Each resource re-checks permission;
 * results include only data the actor may see. Expanded per module in later phases.
 */
class SearchService
{
    public function search(string $query, int $perGroup = 5): array
    {
        $ctx = app(TenantContext::class);
        $membership = $ctx->membership();
        if (! $membership) {
            return [];
        }
        $access = app(AccessService::class);
        $groups = [];
        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $query).'%';

        if ($access->can($membership, 'lead.read') && class_exists(Lead::class) && \Schema::hasTable('leads')) {
            $rows = Lead::query()
                ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like))
                ->limit($perGroup)->get(['id', 'name', 'phone']);
            if ($rows->isNotEmpty()) {
                $groups[] = ['label' => 'Leads', 'items' => $rows->map(fn ($r) => ['title' => $r->name, 'subtitle' => $r->phone, 'url' => route('leads.show', $r->id)])->all()];
            }
        }

        if ($access->can($membership, 'customer.read') && class_exists(Customer::class) && \Schema::hasTable('customers')) {
            $rows = Customer::query()->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('phone', 'like', $like))
                ->limit($perGroup)->get(['id', 'name', 'phone']);
            if ($rows->isNotEmpty()) {
                $groups[] = ['label' => 'Customers', 'items' => $rows->map(fn ($r) => ['title' => $r->name, 'subtitle' => $r->phone, 'url' => route('customers.show', $r->id)])->all()];
            }
        }

        if ($access->can($membership, 'inventory.read') && class_exists(Unit::class) && \Schema::hasTable('units')) {
            $rows = Unit::query()->where('unit_number', 'like', $like)->limit($perGroup)->get(['id', 'unit_number']);
            if ($rows->isNotEmpty()) {
                $groups[] = ['label' => 'Units', 'items' => $rows->map(fn ($r) => ['title' => 'Unit '.$r->unit_number, 'subtitle' => null, 'url' => route('inventory.index', ['unit' => $r->id])])->all()];
            }
        }

        if ($access->can($membership, 'inventory.read') && class_exists(Project::class) && \Schema::hasTable('projects')) {
            $rows = Project::query()->where('name', 'like', $like)->limit($perGroup)->get(['id', 'name', 'city']);
            if ($rows->isNotEmpty()) {
                $groups[] = ['label' => 'Projects', 'items' => $rows->map(fn ($r) => ['title' => $r->name, 'subtitle' => $r->city, 'url' => route('projects.show', $r->id)])->all()];
            }
        }

        if ($access->can($membership, 'booking.create') && class_exists(Booking::class) && \Schema::hasTable('bookings')) {
            $rows = Booking::query()->where('booking_number', 'like', $like)->limit($perGroup)->get(['id', 'booking_number']);
            if ($rows->isNotEmpty()) {
                $groups[] = ['label' => 'Bookings', 'items' => $rows->map(fn ($r) => ['title' => $r->booking_number, 'subtitle' => null, 'url' => route('bookings.show', $r->id)])->all()];
            }
        }

        return $groups;
    }
}
