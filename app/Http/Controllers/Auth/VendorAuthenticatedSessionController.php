<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dedicated login for vendors (/vendor/login). A vendor signs in here and is
 * sent straight to the vendor dashboard. Non-vendor accounts are rejected so
 * the vendor portal stays separate from the shared customer/admin login.
 */
class VendorAuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Vendor/Login', [
            'status' => session('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $user = Auth::user();

        if (! $user->isVendorAccount()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'This is not a vendor account. Please use the main sign-in page.',
            ]);
        }

        if (! $user->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'This vendor account has been disabled. Please contact an administrator.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->forget(['errors', 'success', 'error']);

        return redirect()->intended(route('vendor.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('vendor.login');
    }
}
