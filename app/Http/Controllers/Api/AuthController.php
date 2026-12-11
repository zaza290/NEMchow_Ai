<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class AuthController extends Controller
{
    /**
     * Authenticate a user using the existing Laravel login validation.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        // Preserve the existing Google-only account behavior.
        if ($user && !$user->password && $user->google_id) {
            return response()->json([
                'message' => 'Please sign in using your Google account.',
                'errors' => [
                    'email' => [
                        'You registered using Google. Please click Continue with Google to log in.',
                    ],
                ],
            ], 422);
        }

        try {
            // Reuse the existing five-attempt rate limiting and validation.
            $request->authenticate();
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ], 422);
        }

        // Regenerate the session ID after successful authentication.
        $request->session()->regenerate();

        $authenticatedUser = Auth::guard('web')->user();

        return response()->json([
            'message' => 'Login successful.',
            'user' => $this->userData($authenticatedUser),
        ]);
    }

    /**
     * Return the currently authenticated user's safe profile data.
     */
    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userData($request->user()),
        ]);
    }

    /**
     * Log out the current session and regenerate its CSRF token.
     */
    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logout successful.',
        ]);
    }

    /**
     * Expose only fields intended for the frontend.
     */
    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'role' => $user->role,
            'store_id' => $user->store_id,
            'student_id' => $user->student_id,
            'department' => $user->department,
            'phone' => $user->phone,
            'status' => $user->status,
            'is_active' => $user->is_active,
            'face_verified' => $user->face_verified,
            'avatar' => $user->avatar,
            'preferred_language' => $user->preferred_language,
        ];
    }
}