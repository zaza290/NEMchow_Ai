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

    public function store(Request $request): RedirectResponse
    {
        $descriptorLength = (int) config('face.descriptor_length', 128);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                'unique:'.User::class,
            ],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'student_id' => ['nullable', 'string'],
            'department' => ['nullable', 'string'],
            'phone' => [
                'nullable',
                'string',
                'regex:/^(09\d{9}|\+639\d{9})$/',
            ],
            'face_descriptor' => ['nullable', 'array', 'size:'.$descriptorLength],
            'face_descriptor.*' => ['numeric'],
            'face_consent' => ['nullable', 'boolean'],
        ], [
            'phone.regex' => 'Enter a valid Philippine mobile number: 09XXXXXXXXX or +639XXXXXXXXX.',
        ]);

        $faceDescriptor = $request->input('face_descriptor');

        $shouldEnrollFace = (bool) config('face.enabled', true)
            && is_array($faceDescriptor)
            && $request->boolean('face_consent')
            && FaceMatcher::isValidDescriptor($faceDescriptor, $descriptorLength);

        $firstName = trim($validated['first_name']);
        $middleName = isset($validated['middle_name'])
            ? trim($validated['middle_name'])
            : '';
        $lastName = trim($validated['last_name']);

        $fullName = implode(' ', array_filter([
            $firstName,
            $middleName,
            $lastName,
        ], fn ($part) => $part !== ''));

        $phone = $validated['phone'] ?? null;

        if ($phone !== null && str_starts_with($phone, '09')) {
            $phone = '+63'.substr($phone, 1);
        }

        $user = User::create([
            'name' => $fullName,
            'first_name' => $firstName,
            'middle_name' => $middleName !== '' ? $middleName : null,
            'last_name' => $lastName,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'user',
            'student_id' => $validated['student_id'] ?? null,
            'department' => $validated['department'] ?? null,
            'phone' => $phone,
        ]);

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

        return redirect()->route('verification.notice')
            ->with('success', 'Account created. Please verify your email address to continue.');
    }
}