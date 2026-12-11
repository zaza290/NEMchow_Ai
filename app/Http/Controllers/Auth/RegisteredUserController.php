<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\FaceProfile;
use App\Models\User;
use App\Services\FaceMatcher;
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
     * Face enrollment is optional and only occurs when face recognition
     * is enabled, consent is provided, and the descriptor is valid.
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

        $faceDescriptor = $request->input('face_descriptor');

        $shouldEnrollFace = (bool) config('face.enabled', true)
            && is_array($faceDescriptor)
            && $request->boolean('face_consent')
            && FaceMatcher::isValidDescriptor($faceDescriptor, $descriptorLength);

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

        // Optional face enrollment never prevents normal account registration.
        if ($shouldEnrollFace) {
            FaceProfile::create([
                'user_id' => $user->id,
                'encrypted_descriptor' => array_map('floatval', $faceDescriptor),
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