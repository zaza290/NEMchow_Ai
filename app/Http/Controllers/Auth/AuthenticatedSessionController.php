<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $user = User::where('email', $request->email)->first();

        // Handle edge case for Google-registered users
        if ($user && !$user->password && $user->google_id) {
            throw ValidationException::withMessages([
                'email' => ['You registered using Google. Please click \'Continue with Google\' to log in.'],
            ]);
        }

        $request->authenticate();

        $request->session()->regenerate();
        $request->session()->forget(['errors', 'success', 'error']);

        $user = Auth::user();

        if ($user->isVendorAccount()) {
            return redirect()->route('vendor.dashboard');
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $isVendor = Auth::user()?->isVendorAccount() ?? false;

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($isVendor) {
            return redirect()->route('vendor.login');
        }

        return redirect('/');
    }
}
