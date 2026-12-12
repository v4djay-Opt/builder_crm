<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Membership;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves tenant strictly from the authenticated user's active membership.
 * The session stores the chosen tenant id; input-supplied tenant ids are never trusted.
 */
class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $ctx = app(TenantContext::class);
        $ctx->forget();

        $user = Auth::user();
        if (! $user) {
            return $next($request);
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'This account has been deactivated.']);
        }

        $tenantId = $request->session()->get('tenant_id');
        $query = Membership::with('tenant')->where('user_id', $user->id)->where('is_active', true)
            ->whereHas('tenant', fn ($q) => $q->where('is_active', true));

        if ($tenantId) {
            $membership = (clone $query)->where('tenant_id', $tenantId)->first();
        } else {
            $membership = $query->orderBy('created_at')->first();
        }

        if (! $membership) {
            // Last resort: first active membership, or force re-login if none exist.
            $membership = (clone $query)->orderBy('created_at')->first();
            if (! $membership) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['email' => 'No active company membership found.']);
            }
        }

        $request->session()->put('tenant_id', $membership->tenant_id);
        $ctx->set($membership->tenant, $membership, $user);

        return $next($request);
    }
}
