<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\FaceProfile;
use App\Models\User;
use App\Services\FaceMatcher;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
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
                'required', 'string', 'lowercase', 'email:rfc', 'max:255',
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
        $shouldEnrollFace = false;

        // A submitted face descriptor must be valid and accompanied by consent.
        if (is_array($faceDescriptor)) {
            if (! config('face.enabled', true)) {
                throw ValidationException::withMessages([
                    'face_descriptor' => 'Face sign-in is currently unavailable. You can register using your password.',
                ]);
            }

            if (! $request->boolean('face_consent')) {
                throw ValidationException::withMessages([
                    'face_descriptor' => 'Please agree to the face sign-in consent before submitting your face data.',
                ]);
            }

            if (! FaceMatcher::isValidDescriptor($faceDescriptor, $descriptorLength)) {
                throw ValidationException::withMessages([
                    'face_descriptor' => 'The face data is invalid. Please capture your face again.',
                ]);
            }

            $shouldEnrollFace = true;
        }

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

        // Check existing registrations before creating the new account.
        $user = DB::transaction(function () use (
            $validated,
            $firstName,
            $middleName,
            $lastName,
            $fullName,
            $phone,
            $faceDescriptor,
            $shouldEnrollFace,
            $descriptorLength
        ) {
            if ($shouldEnrollFace) {
                $otherProfiles = FaceProfile::query()->get();

                foreach ($otherProfiles as $otherProfile) {
                    try {
                        $existingDescriptor = $otherProfile->encrypted_descriptor;
                    } catch (DecryptException $exception) {
                        Log::warning('Registration: skipped an unreadable existing face profile.', [
                            'face_profile_id' => $otherProfile->id,
                            'exception_class' => get_class($exception),
                        ]);

                        continue;
                    }

                    if (
                        ! is_array($existingDescriptor)
                        || ! FaceMatcher::isValidDescriptor(
                            $existingDescriptor,
                            $descriptorLength
                        )
                    ) {
                        continue;
                    }

                    $registrationDescriptor = array_map('floatval', $faceDescriptor);
                    $distance = FaceMatcher::distance(
                        $registrationDescriptor,
                        $existingDescriptor
                    );
                    $threshold = (float) config('face.match_threshold', 0.5);

                    if ($distance <= $threshold) {
                        Log::warning('Registration: duplicate face match detected.', [
                            'face_profile_id' => $otherProfile->id,
                            'distance' => round($distance, 6),
                            'threshold' => $threshold,
                        ]);

                        throw ValidationException::withMessages([
                            'face_descriptor' => 'This face is already registered to another account. Please sign in using that account or use your password.',
                        ]);
                    }
                }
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
                    'encrypted_descriptor' => array_map(
                        'floatval',
                        $faceDescriptor
                    ),
                    'is_active' => true,
                ]);

                $user->update(['face_verified' => true]);
            }

            return $user;
        });

        Auth::login($user);

        return redirect()->route('dashboard');
    }
}