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
    /**
     * Redirect the user to the Google authentication page.
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function redirectToGoogle()
    {
        $provider = Socialite::driver('google');
        $provider->setHttpClient($this->httpClient());

        return $provider
            ->redirectUrl($this->callbackUrl())
            ->redirect();
    }

    /**
     * Obtain the user information from Google.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function handleGoogleCallback()
    {
        try {
            $provider = Socialite::driver('google');
            $provider->setHttpClient($this->httpClient());

            $googleUser = $provider
                ->redirectUrl($this->callbackUrl())
                ->user();

            $user = User::where('google_id', $googleUser->id)
                        ->orWhere('email', $googleUser->email)
                        ->first();

            if ($user) {
                // Update user with google_id and avatar if not already set
                $user->update([
                    'google_id' => $googleUser->id,
                    'avatar' => $googleUser->avatar,
                ]);
            } else {
                // Create a new user
                $user = User::create([
                    'name' => $googleUser->name,
                    'email' => $googleUser->email,
                    'google_id' => $googleUser->id,
                    'avatar' => $googleUser->avatar,
                    'password' => null, // No password for Google users initially
                    'role' => 'student', // Default role
                    'status' => 'active',
                ]);
            }

            Auth::login($user);

            return redirect()->route('dashboard');

        } catch (Throwable $e) {
            report($e);
            return redirect('/login')->with('error', 'Something went wrong while logging in with Google.');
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
