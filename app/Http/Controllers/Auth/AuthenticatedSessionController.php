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
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $user = User::where('email', $request->email)->first();

        if ($user && ! $user->password && $user->google_id) {
            throw ValidationException::withMessages([
                'email' => ['You registered using Google. Please click \'Continue with Google\' to log in.'],
            ]);
        }

        $request->authenticate();

        $request->session()->regenerate();
        $request->session()->forget(['errors', 'success', 'error']);

        $user = Auth::user();

        if ($user->isCustomer() && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'Please verify your email address to continue.');
        }

        if ($user->isVendorAccount()) {
            return redirect()->route('vendor.dashboard');
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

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