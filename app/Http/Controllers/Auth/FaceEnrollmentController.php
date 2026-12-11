<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\FaceProfile;
use App\Services\FaceMatcher;
use Illuminate\Http\Request;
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

        FaceProfile::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'encrypted_descriptor' => array_map('floatval', $data['descriptor']),
                'is_active' => true,
                'failed_attempts' => 0,
                'last_verified_at' => null,
            ]
        );

        $request->user()->update(['face_verified' => true]);

        return back()->with('success', 'Face verification enabled for your account.');
    }

    public function destroy(Request $request)
    {
        $request->user()->faceProfile()->delete();
        $request->user()->update(['face_verified' => false]);

        return back()->with('success', 'Face verification removed.');
    }
}