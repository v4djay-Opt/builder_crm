<?php

use App\Http\Controllers\ReceiptController;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'auth.login')->name('login');
    Route::livewire('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::livewire('/reset-password/{token}', 'auth.reset-password')->name('password.reset');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::post('/tenant/switch', function (Request $request) {
    $user = Auth::user();
    $tenantId = $request->input('tenant_id');
    $valid = $user->activeMemberships()->where('tenant_id', $tenantId)->exists();
    abort_unless($valid, 403, 'Not a member of that company.');
    $request->session()->regenerate();
    $request->session()->put('tenant_id', $tenantId);
    app(AuditService::class)->record('tenant.switch', 'tenant', $tenantId);

    return redirect()->route('dashboard');
})->middleware(['auth', 'tenant'])->name('tenant.switch');

Route::middleware(['auth', 'tenant'])->group(function () {
    Route::livewire('/', 'dashboard')->name('dashboard');
    Route::livewire('/profile', 'profile')->name('profile');
    Route::livewire('/users', 'users.index')->name('users.index');
    Route::livewire('/users/roles', 'users.roles')->name('users.roles');
    Route::livewire('/users/teams', 'users.teams')->name('users.teams');
    Route::livewire('/settings', 'settings.index')->name('settings.index');
    Route::livewire('/settings/audit', 'settings.audit')->name('settings.audit');
    Route::livewire('/projects', 'projects.index')->name('projects.index');
    Route::livewire('/projects/{projectId}', 'projects.show')->name('projects.show');
    Route::livewire('/inventory', 'inventory.index')->name('inventory.index');
    Route::livewire('/leads', 'leads.index')->name('leads.index');
    Route::livewire('/leads/{leadId}', 'leads.show')->name('leads.show');
    Route::livewire('/pipeline', 'pipeline.index')->name('pipeline.index');
    Route::livewire('/follow-ups', 'followups.index')->name('followups.index');
    Route::livewire('/visits', 'visits.index')->name('visits.index');
    Route::livewire('/bookings', 'bookings.index')->name('bookings.index');
    Route::livewire('/bookings/create', 'bookings.create')->name('bookings.create');
    Route::livewire('/bookings/{bookingId}', 'bookings.show')->name('bookings.show');
    Route::livewire('/bookings/{bookingId}/payments', 'bookings.payments')->name('bookings.payments');
    Route::get('/receipts/{receiptId}/pdf', [ReceiptController::class, 'download'])->name('receipts.pdf');
    Route::livewire('/customers', 'customers.index')->name('customers.index');
    Route::livewire('/customers/{customerId}', 'customers.show')->name('customers.show');

        // P6 — partners & post-sales
        Route::get('/partners', \App\Livewire\Partners\Index::class)->name('partners.index');
        Route::get('/post-sales', \App\Livewire\PostSales\Index::class)->name('postsales.index');

        // P7/P8 — integrations & automation
        Route::get('/integrations', \App\Livewire\Integrations\Index::class)->name('integrations.index');

        // P9 — reports
        Route::get('/reports', \App\Livewire\Reports\Index::class)->name('reports.index');
});
