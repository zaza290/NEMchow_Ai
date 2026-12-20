<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\FaceProfile;
use App\Services\FaceMatcher;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FaceEnrollmentController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Face/Enroll', [
            'hasProfile' => (bool) $user->face_verified,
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
                'descriptor' => 'Face enrollment is currently unavailable.',
            ]);
        }

        $length = (int) config('face.descriptor_length', 128);

        $data = $request->validate([
            'descriptor' => 'required|array|size:'.$length,
            'descriptor.*' => 'numeric',
            'consent' => 'accepted',
        ]);

        if (! FaceMatcher::isValidDescriptor($data['descriptor'], $length)) {
            throw ValidationException::withMessages([
                'descriptor' => 'The face data is invalid. Please try again.',
            ]);
        }

        $user = $request->user();
        $now = now();

        // Use Laravel's encrypted:array cast to generate compatible ciphertext.
        // This avoids decrypting an existing profile with an old APP_KEY.
        $temporaryProfile = new FaceProfile();
        $temporaryProfile->encrypted_descriptor = array_map(
            'floatval',
            $data['descriptor']
        );

        $encryptedDescriptor = $temporaryProfile->getAttributes()['encrypted_descriptor'];
        $descriptor = array_map('floatval', $data['descriptor']);

        DB::transaction(function () use ($user, $now, $encryptedDescriptor, $descriptor) {
            // Check other accounts before enrolling this face.
            $otherProfiles = FaceProfile::query()
                ->where('user_id', '!=', $user->id)
                ->get();

            $length = (int) config('face.descriptor_length', 128);

            foreach ($otherProfiles as $otherProfile) {
                try {
                    $existingDescriptor = $otherProfile->encrypted_descriptor;
                } catch (DecryptException $exception) {
                    Log::warning('Face enrollment: skipped an unreadable existing profile.', [
                        'face_profile_id' => $otherProfile->id,
                        'exception_class' => get_class($exception),
                    ]);

                    continue;
                }

                if (
                    ! is_array($existingDescriptor)
                    || ! FaceMatcher::isValidDescriptor($existingDescriptor, $length)
                ) {
                    continue;
                }

                $distance = FaceMatcher::distance($descriptor, $existingDescriptor);
                $threshold = (float) config('face.match_threshold', 0.5);

                if ($distance <= $threshold) {
                    Log::warning('Face enrollment: duplicate face match detected.', [
                        'face_profile_id' => $otherProfile->id,
                        'distance' => round($distance, 6),
                        'threshold' => $threshold,
                    ]);

                    throw ValidationException::withMessages([
                        'descriptor' => 'This face is already registered to another account. Please sign in using that account or use your password.',
                    ]);
                }
            }

            $values = [
                'encrypted_descriptor' => $encryptedDescriptor,
                'is_active' => true,
                'failed_attempts' => 0,
                'last_verified_at' => null,
                'updated_at' => $now,
            ];

            $exists = DB::table('face_profiles')
                ->where('user_id', $user->id)
                ->exists();

            if ($exists) {
                // Query Builder bypasses the encrypted Eloquent cast.
                // This replaces old ciphertext without decrypting it.
                DB::table('face_profiles')
                    ->where('user_id', $user->id)
                    ->update($values);
            } else {
                DB::table('face_profiles')->insert(array_merge(
                    $values,
                    [
                        'user_id' => $user->id,
                        'created_at' => $now,
                    ]
                ));
            }

            $user->update(['face_verified' => true]);
        });

        return back()->with(
            'success',
            'Face verification enabled for your account.'
        );
    }

    public function destroy(Request $request)
    {
        $request->user()->faceProfile()->delete();
        $request->user()->update(['face_verified' => false]);

        return back()->with('success', 'Face verification removed.');
    }
}
