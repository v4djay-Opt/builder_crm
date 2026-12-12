<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    protected $signature = 'crm:admin:create {tenant : tenant slug} {email} {name} {--password=}';

    protected $description = 'Create a tenant super admin (protected interactive command)';

    public function handle(TenantProvisioner $provisioner): int
    {
        if (env('DEMO_MODE') && app()->environment('production')) {
            $this->error('DEMO_MODE must be false in production.');

            return self::FAILURE;
        }
        $tenant = Tenant::where('slug', $this->argument('tenant'))->first();
        if (! $tenant) {
            $this->error('Tenant not found.');

            return self::FAILURE;
        }
        $password = $this->option('password') ?? $this->secret('Password (min 10 chars, mixed case + number)');
        if (! $password || strlen($password) < 10) {
            $this->error('Password too weak.');

            return self::FAILURE;
        }
        $user = User::firstOrCreate(
            ['email' => strtolower($this->argument('email'))],
            ['name' => $this->argument('name'), 'password' => Hash::make($password)]
        );
        $user->forceFill(['password' => Hash::make($password), 'password_changed_at' => now(), 'is_active' => true])->save();
        $provisioner->addMember($tenant, $user, ['Super Admin']);
        $this->info('Admin membership ready for '.$user->email.' in '.$tenant->name);

        return self::SUCCESS;
    }
}
