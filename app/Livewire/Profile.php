<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Services\AccessService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Profile extends Component
{
    public string $currentPassword = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function changePassword(): void
    {
        $this->validate([
            'currentPassword' => ['required'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);
        $user = app(TenantContext::class)->user();
        if (! Hash::check($this->currentPassword, $user->password)) {
            $this->addError('currentPassword', 'Current password is incorrect.');

            return;
        }
        $user->forceFill(['password' => Hash::make($this->password), 'password_changed_at' => now()])->save();
        // revoke other sessions
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', session()->getId())->delete();
        $this->reset(['currentPassword', 'password', 'password_confirmation']);
        session()->flash('toast', 'Password updated. Other sessions were signed out.');
    }

    public function render()
    {
        $ctx = app(TenantContext::class);
        $membership = $ctx->membership();

        return view('livewire.profile', [
            'user' => $ctx->user(),
            'roles' => $membership?->roles ?? collect(),
            'permissions' => $membership ? app(AccessService::class)->permissionCodes($membership) : [],
        ]);
    }
}
