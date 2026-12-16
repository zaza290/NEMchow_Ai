<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use GuzzleHttp\Client as HttpClient;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirectToGoogle()
    {
        $provider = Socialite::driver('google');
        $provider->setHttpClient($this->httpClient());

        return $provider
            ->redirectUrl($this->callbackUrl())
            ->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $provider = Socialite::driver('google');
            $provider->setHttpClient($this->httpClient());

            $googleUser = $provider
                ->redirectUrl($this->callbackUrl())
                ->user();

            $googleEmailVerified = ($googleUser->user['email_verified'] ?? false) === true;

            if (! $googleUser->email || ! $googleUser->id) {
                return redirect('/login')
                    ->with('error', 'Google did not provide the required account information.');
            }

            // A Google ID already linked to an account is the primary identity match.
            $user = User::where('google_id', $googleUser->id)->first();

            if (! $user) {
                // Link an existing email account only when Google explicitly verifies it.
                $user = User::where('email', $googleUser->email)->first();

                if ($user && ! $googleEmailVerified) {
                    return redirect('/login')->with(
                        'error',
                        'Google has not confirmed this email address. Please use your password or verify your Google account.'
                    );
                }
            }

            if ($user) {
                $updates = [
                    'google_id' => $googleUser->id,
                    'avatar' => $googleUser->avatar,
                ];

                if ($googleEmailVerified && ! $user->hasVerifiedEmail()) {
                    $updates['email_verified_at'] = now();
                }

                $user->update($updates);
            } else {
                // Do not create a Google account from an unverified email.
                if (! $googleEmailVerified) {
                    return redirect('/login')->with(
                        'error',
                        'Google has not confirmed this email address. Please verify your Google account and try again.'
                    );
                }

                $user = User::create([
                    'name' => $googleUser->name ?: $googleUser->email,
                    'email' => $googleUser->email,
                    'google_id' => $googleUser->id,
                    'avatar' => $googleUser->avatar,
                    'password' => null,
                    'role' => 'student',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);
            }

            Auth::login($user);

            request()->session()->regenerate();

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

            return redirect()->route('dashboard');

        } catch (Throwable $e) {
            report($e);

            return redirect('/login')
                ->with('error', 'Something went wrong while logging in with Google.');
        }
    }

    private function callbackUrl(): string
    {
        $configured = config('services.google.redirect');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $request = request();

        return rtrim($request->getSchemeAndHttpHost(), '/').'/auth/google/callback';
    }

    private function httpClient(): HttpClient
    {
        $caBundle = 'C:\\laragon\\etc\\ssl\\cacert.pem';

        return new HttpClient(file_exists($caBundle)
            ? ['verify' => $caBundle, 'timeout' => 20]
            : ['timeout' => 20]);
    }
}