<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class FaceSignInController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'role' => $request->string('role')->toString(),
            'status' => $request->string('status')->toString(),
        ];

        $baseQuery = DB::table('face_profiles');

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->where('is_active', true)->count(),
            'inactive' => (clone $baseQuery)->where('is_active', false)->count(),
        ];

        $query = DB::table('face_profiles as fp')
            ->join('users as u', 'u.id', '=', 'fp.user_id')
            ->select([
                'u.id as user_id',
                'u.name',
                'u.first_name',
                'u.middle_name',
                'u.last_name',
                'u.email',
                'u.role',
                'fp.is_active',
                'fp.created_at as enrolled_at',
                'fp.last_verified_at',
            ]);

        if ($filters['search'] !== '') {
            $search = $filters['search'];

            $query->where(function ($sub) use ($search) {
                $sub->where('u.name', 'like', "%{$search}%")
                    ->orWhere('u.first_name', 'like', "%{$search}%")
                    ->orWhere('u.middle_name', 'like', "%{$search}%")
                    ->orWhere('u.last_name', 'like', "%{$search}%")
                    ->orWhere('u.email', 'like', "%{$search}%");
            });
        }

        if ($filters['role'] !== '') {
            $query->where('u.role', $filters['role']);
        }

        if ($filters['status'] === 'active') {
            $query->where('fp.is_active', true);
        } elseif ($filters['status'] === 'inactive') {
            $query->where('fp.is_active', false);
        }

        $profiles = $query
            ->orderByDesc('fp.created_at')
            ->paginate(15)
            ->withQueryString();

        $roles = DB::table('users')
            ->join('face_profiles', 'face_profiles.user_id', '=', 'users.id')
            ->distinct()
            ->orderBy('users.role')
            ->pluck('users.role');

        return Inertia::render('Admin/FaceSignIn/Index', [
            'profiles' => $profiles,
            'stats' => $stats,
            'filters' => $filters,
            'roles' => $roles,
        ]);
    }
}
