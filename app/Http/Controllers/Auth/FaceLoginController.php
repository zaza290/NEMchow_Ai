<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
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
    public function create(): Response
    {
        return Inertia::render('Auth/FaceLogin', [
            'threshold' => (float) config('face.match_threshold', 0.5),
            'descriptorLength' => (int) config('face.descriptor_length', 128),
            'scriptUrl' => config('face.script_url'),
            'modelsUrl' => config('face.models_url'),
        ]);
    }

    public function store(Request $request)
    {
        if (! config('face.enabled', true)) {
            throw ValidationException::withMessages([
                'face' => 'Face sign-in is currently unavailable. Please use your password.',
            ]);
        }

        $length = (int) config('face.descriptor_length', 128);

        $data = $request->validate([
            'email' => 'required|string|email',
            'descriptor' => 'required|array|size:'.$length,
            'descriptor.*' => 'numeric',
        ]);

        if (! FaceMatcher::isValidDescriptor($data['descriptor'], $length)) {
            throw ValidationException::withMessages([
                'face' => 'Face sign-in failed. Please use your email and password instead.',
            ]);
        }

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->face_verified || ! $user->is_active) {
            throw ValidationException::withMessages([
                'face' => 'Face sign-in failed. Please use your email and password instead.',
            ]);
        }

        $profile = $user->faceProfile;

        if (! $profile || ! $profile->isUsable()) {
            throw ValidationException::withMessages([
                'face' => 'Face sign-in failed. Please use your email and password instead.',
            ]);
        }

        try {
            $stored = $profile->encrypted_descriptor;
        } catch (DecryptException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'face' => 'Your saved face profile is no longer compatible. Please use your email and password, then enroll your face again.',
            ]);
        }

        if (
            ! is_array($stored)
            || ! FaceMatcher::isValidDescriptor($stored, $length)
        ) {
            throw ValidationException::withMessages([
                'face' => 'Face sign-in failed. Please use your email and password instead.',
            ]);
        }

        $matched = FaceMatcher::matches($stored, $data['descriptor']);

        if (! $matched) {
            throw ValidationException::withMessages([
                'face' => 'Face sign-in failed. Please use your email and password instead.',
            ]);
        }

        $profile->update([
            'failed_attempts' => 0,
            'last_verified_at' => now(),
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
