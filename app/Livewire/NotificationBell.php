<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Notification;
use App\Support\TenantContext;
use Livewire\Component;

class NotificationBell extends Component
{
    public bool $open = false;

    public function markRead(string $id): void
    {
        $membership = app(TenantContext::class)->membership();
        Notification::where('id', $id)->where('membership_id', $membership->id)->update(['read_at' => now()]);
    }

    public function markAllRead(): void
    {
        $membership = app(TenantContext::class)->membership();
        Notification::where('membership_id', $membership->id)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function render()
    {
        $membership = app(TenantContext::class)->membership();
        $items = collect();
        $unread = 0;
        if ($membership) {
            try {
                $items = Notification::where('membership_id', $membership->id)->latest()->limit(10)->get();
                $unread = Notification::where('membership_id', $membership->id)->whereNull('read_at')->count();
            } catch (\Throwable) {
                // notifications table may not exist yet during early bootstrap
            }
        }

        return view('livewire.notification-bell', ['items' => $items, 'unread' => $unread]);
    }
}
