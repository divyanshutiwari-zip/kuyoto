<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/**
 * Brand team members (flag `team_members`) log in with their own email but work inside the owner's account.
 * viewer: read only · accountant: read + pay / wallet / invoices · manager: everything except team, password and account deletion.
 */
class TeamAccess
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user('web');
        if (! $u || ! $u->owner_id) {
            return $next($request);
        }
        $owner = User::find($u->owner_id);
        abort_unless($owner && $owner->status === 'active' && feature('team_members', $owner), 403, __('ui.team.inactive'));
        $name = preg_replace('/^api\./', '', (string) $request->route()?->getName());
        $read = $request->isMethodSafe();
        $allowed = match ($u->team_role) {
            'manager' => ! str_starts_with($name, 'brand.team') && ! in_array($name, ['brand.settings.destroy', 'brand.settings.password', 'brand.settings.logout_others'], true),
            'accountant' => $read || str_starts_with($name, 'brand.wallet') || str_starts_with($name, 'brand.invoices') || in_array($name, ['brand.bookings.checkout', 'brand.bookings.coupon', 'brand.notifications.read'], true),
            default => $read || $name === 'brand.notifications.read',
        };
        if (! $allowed) {
            return $request->expectsJson() ? response()->json(['ok' => false, 'message' => __('ui.team.denied')], 403) : back()->with('error', __('ui.team.denied'));
        }
        $request->attributes->set('team_member', $u);
        auth('web')->setUser($owner);

        return $next($request);
    }
}
