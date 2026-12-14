<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\FaceProfile;
use App\Models\User;
use App\Services\FaceMatcher;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FaceLoginController extends Controller
{
    private const PENDING_MATCH_KEY = 'face_login_pending_match';
    private const PENDING_MATCH_TTL = 120;

    public function create(): Response
    {
        $pending = session(self::PENDING_MATCH_KEY);

        if (
            ! is_array($pending)
            || ($pending['expires_at'] ?? 0) < now()->timestamp
        ) {
            session()->forget(self::PENDING_MATCH_KEY);
        }

        return Inertia::render('Auth/FaceLogin', [
            'threshold' => (float) config('face.match_threshold', 0.5),
            'descriptorLength' => (int) config('face.descriptor_length', 128),
            'scriptUrl' => config('face.script_url'),
            'modelsUrl' => config('face.models_url'),
            'candidate' => null,
        ]);
    }

    public function identify(Request $request)
    {
        if (! config('face.enabled', true)) {
            throw ValidationException::withMessages([
                'face' => 'Face sign-in is currently unavailable. Please use your password.',
            ]);
        }

        $length = (int) config('face.descriptor_length', 128);

        $data = $request->validate([
            'descriptor' => 'required|array|size:'.$length,
            'descriptor.*' => 'numeric',
        ]);

        if (! FaceMatcher::isValidDescriptor($data['descriptor'], $length)) {
            throw ValidationException::withMessages([
                'face' => 'Face sign-in failed. Please try again or use your password.',
            ]);
        }

        $matches = [];

        $profiles = FaceProfile::query()
            ->where('is_active', true)
            ->whereHas('user', function ($query) {
                $query->where('is_active', true)
                    ->where('face_verified', true);
            })
            ->with('user')
            ->get();

        foreach ($profiles as $profile) {
            try {
                $stored = $profile->encrypted_descriptor;
            } catch (DecryptException $exception) {
                report($exception);
                continue;
            }

            if (
                ! is_array($stored)
                || ! FaceMatcher::isValidDescriptor($stored, $length)
            ) {
                continue;
            }

            if (FaceMatcher::matches($stored, $data['descriptor'])) {
                $matches[] = $profile;
            }

            // More than one match is ambiguous. Do not select an account.
            if (count($matches) > 1) {
                break;
            }
        }

        if (count($matches) !== 1) {
            session()->forget(self::PENDING_MATCH_KEY);

            throw ValidationException::withMessages([
                'face' => 'We could not identify one matching account. Please try again or sign in using your password.',
            ]);
        }

        $profile = $matches[0];
        $user = $profile->user;

        if (! $user || ! $user->is_active || ! $user->face_verified) {
            session()->forget(self::PENDING_MATCH_KEY);

            throw ValidationException::withMessages([
                'face' => 'Face sign-in failed. Please use your password.',
            ]);
        }

        session()->put(self::PENDING_MATCH_KEY, [
            'user_id' => $user->id,
            'profile_id' => $profile->id,
            'expires_at' => now()->addSeconds(self::PENDING_MATCH_TTL)->timestamp,
        ]);

        return redirect()->route('face.login.confirm');
    }

    public function confirmPage(): Response|\Illuminate\Http\RedirectResponse
    {
        $pending = session(self::PENDING_MATCH_KEY);

        if (
            ! is_array($pending)
            || ($pending['expires_at'] ?? 0) < now()->timestamp
        ) {
            session()->forget(self::PENDING_MATCH_KEY);

            return redirect()->route('face.login')
                ->withErrors(['face' => 'Your face confirmation expired. Please scan again.']);
        }

        $user = User::query()
            ->whereKey($pending['user_id'] ?? null)
            ->where('is_active', true)
            ->where('face_verified', true)
            ->first();

        $profile = $user?->faceProfile;

        if (
            ! $user
            || ! $profile
            || ! $profile->isUsable()
            || $profile->id !== ($pending['profile_id'] ?? null)
        ) {
            session()->forget(self::PENDING_MATCH_KEY);

            return redirect()->route('face.login')
                ->withErrors(['face' => 'The matched account is no longer available. Please scan again.']);
        }

        return Inertia::render('Auth/FaceLogin', [
            'threshold' => (float) config('face.match_threshold', 0.5),
            'descriptorLength' => (int) config('face.descriptor_length', 128),
            'scriptUrl' => config('face.script_url'),
            'modelsUrl' => config('face.models_url'),
            'candidate' => [
                'name' => $user->full_name,
            ],
        ]);
    }

    public function confirm(Request $request)
    {
        $pending = session(self::PENDING_MATCH_KEY);

        if (
            ! is_array($pending)
            || ($pending['expires_at'] ?? 0) < now()->timestamp
        ) {
            session()->forget(self::PENDING_MATCH_KEY);

            throw ValidationException::withMessages([
                'face' => 'Your face confirmation expired. Please scan again.',
            ]);
        }

        $user = User::query()
            ->whereKey($pending['user_id'] ?? null)
            ->where('is_active', true)
            ->where('face_verified', true)
            ->first();

        $profile = $user?->faceProfile;

        if (
            ! $user
            || ! $profile
            || ! $profile->isUsable()
            || $profile->id !== ($pending['profile_id'] ?? null)
        ) {
            session()->forget(self::PENDING_MATCH_KEY);

            throw ValidationException::withMessages([
                'face' => 'The matched account is no longer available. Please scan again.',
            ]);
        }

        $profile->update([
            'failed_attempts' => 0,
            'last_verified_at' => now(),
        ]);

        session()->forget(self::PENDING_MATCH_KEY);

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function cancel()
    {
        session()->forget(self::PENDING_MATCH_KEY);

        return redirect()->route('face.login');
    }
}
