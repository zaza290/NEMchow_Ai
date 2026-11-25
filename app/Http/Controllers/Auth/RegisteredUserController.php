<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\FaceProfile;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'faceEnabled' => (bool) config('face.enabled', true),
            'threshold' => (float) config('face.match_threshold', 0.5),
            'descriptorLength' => (int) config('face.descriptor_length', 128),
            'scriptUrl' => config('face.script_url'),
            'modelsUrl' => config('face.models_url'),
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * Face enrollment is optional: when the browser sends a `face_descriptor`
     * (128 floats) together with `face_consent`, the descriptor is stored
     * encrypted and the account is marked `face_verified`. If the camera is
     * unavailable the account is simply created without a face profile.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $descriptorLength = (int) config('face.descriptor_length', 128);
        $nameParts = preg_split('/\s+/', trim((string) $request->input('name')), 2) ?: [];

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class,
            ],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'student_id' => 'nullable|string',
            'department' => 'nullable|string',
            'phone' => 'nullable|string',
            'face_descriptor' => 'nullable|array|size:'.$descriptorLength,
            'face_descriptor.*' => 'numeric',
            'face_consent' => 'nullable|boolean',
        ]);

        $user = User::create([
            'name' => $request->name,
            'first_name' => $nameParts[0] ?? null,
            'last_name' => $nameParts[1] ?? null,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'user',
            'student_id' => $request->student_id,
            'department' => $request->department,
            'phone' => $request->phone,
        ]);

        // Optional face enrollment (never blocks a successful registration).
        if ($request->filled('face_descriptor') && $request->boolean('face_consent')) {
            FaceProfile::create([
                'user_id' => $user->id,
                'encrypted_descriptor' => array_map('floatval', $request->input('face_descriptor')),
                'is_active' => true,
            ]);

            $user->update(['face_verified' => true]);
        }

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('dashboard')
            ->with('success', 'Account registered successfully!');
    }
}
