<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Membership;
use App\Services\AccessService;
use Illuminate\Support\Facades\Route;

class Navigation
{
    /** Sidebar modules, filtered by permission. Mirrors reference IA. */
    public static function items(Membership $membership): array
    {
        $access = app(AccessService::class);
        $can = fn (string $perm) => $access->can($membership, $perm);

        $all = [
            ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'perm' => null],
            ['route' => 'leads.index', 'label' => 'Leads', 'icon' => 'leads', 'perm' => 'lead.read'],
            ['route' => 'followups.index', 'label' => 'Follow-ups', 'icon' => 'followups', 'perm' => 'followup.manage'],
            ['route' => 'pipeline.index', 'label' => 'Sales Pipeline', 'icon' => 'pipeline', 'perm' => 'lead.read'],
            ['route' => 'projects.index', 'label' => 'Projects', 'icon' => 'projects', 'perm' => 'inventory.read'],
            ['route' => 'inventory.index', 'label' => 'Inventory', 'icon' => 'inventory', 'perm' => 'inventory.read'],
            ['route' => 'visits.index', 'label' => 'Site Visits', 'icon' => 'visits', 'perm' => 'visit.manage'],
            ['route' => 'bookings.index', 'label' => 'Bookings', 'icon' => 'bookings', 'perm' => 'booking.create'],
            ['route' => 'customers.index', 'label' => 'Customers', 'icon' => 'customers', 'perm' => 'customer.read'],
            ['route' => 'payments.index', 'label' => 'Payments', 'icon' => 'payments', 'perm' => 'payment.read'],
            ['route' => 'partners.index', 'label' => 'Channel Partners', 'icon' => 'partners', 'perm' => 'partner.manage'],
            ['route' => 'documents.index', 'label' => 'Documents', 'icon' => 'documents', 'perm' => 'document.read'],
            ['route' => 'postsales.index', 'label' => 'Post-Sales', 'icon' => 'postsales', 'perm' => 'postsales.manage'],
            ['route' => 'integrations.index', 'label' => 'Integrations', 'icon' => 'integrations', 'perm' => 'integration.manage'],
            ['route' => 'reports.index', 'label' => 'Reports', 'icon' => 'reports', 'perm' => 'report.read'],
            ['route' => 'users.index', 'label' => 'Users & Roles', 'icon' => 'users-cog', 'perm' => 'user.manage'],
            ['route' => 'settings.index', 'label' => 'Settings', 'icon' => 'settings', 'perm' => 'settings.manage'],
        ];

        return array_values(array_filter($all, fn ($item) => ($item['perm'] === null || $can($item['perm'])) && Route::has($item['route'])));
    }

    /** Mobile bottom nav (role-aware subset). */
    public static function mobileItems(array $items): array
    {
        $pref = ['dashboard' => 'Home', 'leads.index' => 'Leads', 'followups.index' => 'Tasks'];
        $out = [];
        foreach ($items as $item) {
            if (isset($pref[$item['route']])) {
                $out[] = array_merge($item, ['label' => $pref[$item['route']]]);
            }
        }

        return array_slice($out, 0, 3);
    }
}
