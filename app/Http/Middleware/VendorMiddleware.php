<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards every /vendor route. Only an authenticated store operator
 * (role `vendor` or `vendor_admin`) with an active account may pass.
 * Everyone else is sent back to the vendor login / their own dashboard,
 * so an admin can never see vendor-only data by visiting /vendor/*.
 */
class VendorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Not signed in at all -> vendor login screen.
        if (! $user) {
            return redirect()->route('vendor.login');
        }

        // Signed in but not a vendor (e.g. an admin or a customer) -> their
        // own dashboard, never the vendor area.
        if (! $user->isVendorAccount()) {
            return redirect()->route('dashboard')
                ->with('error', 'That area is reserved for store vendors.');
        }

        // Disabled vendor account -> log out and explain.
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('vendor.login')
                ->with('error', 'Your vendor account has been disabled. Please contact an administrator.');
        }

        return $next($request);
    }
}
