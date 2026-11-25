<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FaceMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Sign in with face": compares a live descriptor captured in the browser
 * against the encrypted descriptor stored for the account. Falls back to the
 * normal password login when there is no match or no profile.
 */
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
        $length = (int) config('face.descriptor_length', 128);

        $data = $request->validate([
            'email' => 'required|string|email',
            'descriptor' => 'required|array|size:'.$length,
            'descriptor.*' => 'numeric',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->face_verified) {
            throw ValidationException::withMessages([
                'face' => 'No face profile is enrolled for that e-mail. Please sign in with your password.',
            ]);
        }

        $profile = $user->faceProfile;

        if (! $profile || ! $profile->isUsable()) {
            throw ValidationException::withMessages([
                'face' => 'Face sign-in is unavailable for this account. Please use your password.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'face' => 'This account has been disabled. Please contact an administrator.',
            ]);
        }

        $stored = $profile->encrypted_descriptor;

        if (! is_array($stored) || count($stored) !== count($data['descriptor'])) {
            throw ValidationException::withMessages([
                'face' => 'The stored face profile is not compatible. Please re-enroll your face.',
            ]);
        }

        if (! FaceMatcher::matches($stored, $data['descriptor'])) {
            $profile->increment('failed_attempts');

            throw ValidationException::withMessages([
                'face' => 'Face did not match. Please try again or sign in with your password.',
            ]);
        }

        $profile->update(['failed_attempts' => 0, 'last_verified_at' => now()]);

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
