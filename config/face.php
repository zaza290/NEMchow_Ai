<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Face Recognition
    |--------------------------------------------------------------------------
    | Configuration for the optional face-verification flow used during
    | registration ("sign up with face") and login ("sign in with face").
    |
    | Privacy: only a numeric face DESCRIPTOR (128 floats) is ever sent to the
    | backend. It is stored encrypted (see App\Models\FaceProfile). No raw
    | image, frame or video is persisted.
    */

    // Master switch. When false the camera steps stay hidden and every
    // account simply falls back to e-mail + password.
    // APP_FACE_ENABLED is the current flag; FACE_RECOGNITION_ENABLED is kept
    // as a backwards-compatible fallback.
    'enabled' => env('APP_FACE_ENABLED', env('FACE_RECOGNITION_ENABLED', true)),

    // Euclidean distance below which two descriptors are considered the same
    // person. face-api.js descriptors commonly match around 0.4-0.6; 0.5 is
    // the usual balance between false accepts and false rejects.
    'match_threshold' => (float) env('FACE_MATCH_THRESHOLD', 0.5),

    // Expected descriptor length (face-api.js FaceRecognitionNet = 128).
    'descriptor_length' => (int) env('FACE_DESCRIPTOR_LENGTH', 128),

    // Legacy compatibility setting. Permanent face-profile lockout is disabled.
    // Face login attempts are controlled by the face-login rate limiter instead.
    'max_failed_attempts' => (int) env('FACE_MAX_FAILED_ATTEMPTS', 5),

    // Browser assets. face-api.js is loaded from a CDN in the browser; the
    // model weights are fetched from the same place. Override these in .env
    // to self-host when the machine has no internet access.
    'script_url' => env('FACE_SCRIPT_URL', 'https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js'),
    'models_url' => env('FACE_MODELS_URL', 'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@0.22.2/weights'),

];
