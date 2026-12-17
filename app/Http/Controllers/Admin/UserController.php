<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * User AND vendor account management. Lists every account (customers,
 * students, faculty, vendors and admins) with a role filter, and lets an
 * administrator activate / deactivate or remove an account.
 */
class UserController extends Controller
{
    private const ROLES = ['user', 'student', 'faculty', 'vendor', 'vendor_admin', 'admin'];

    public function index(Request $request)
    {
        $role = $request->string('role')->toString();
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();

        $query = User::query()
            ->with('store:id,name')
            ->withCount('orders');

        if ($role === 'customer') {
            $query->whereIn('role', ['user', 'student', 'faculty', 'customer']);
        } elseif ($role === 'vendor') {
            $query->whereIn('role', ['vendor', 'vendor_admin']);
        } elseif ($role === 'admin') {
            $query->where('role', 'admin');
        }
        if ($status !== '' && in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $terms = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [$search];

                foreach ($terms as $term) {
                    $query->where(function ($termQuery) use ($term) {
                        $termQuery->where('name', 'like', '%' . $term . '%')
                            ->orWhere('first_name', 'like', '%' . $term . '%')
                            ->orWhere('last_name', 'like', '%' . $term . '%')
                            ->orWhere('email', 'like', '%' . $term . '%')
                            ->orWhere('student_id', 'like', '%' . $term . '%');
                    });
                }
            });
        }

        $users = $query->orderByRaw('CASE WHEN last_login_at IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('last_login_at')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => ['role' => $role, 'search' => $search, 'status' => $status],
            'counts' => [
                'total' => User::count(),
                'customers' => User::whereIn('role', ['user', 'student', 'faculty', 'customer'])->count(),
                'vendors' => User::whereIn('role', ['vendor', 'vendor_admin'])->count(),
                'admins' => User::where('role', 'admin')->count(),
            ],
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'status' => ['sometimes', 'in:active,inactive'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        // Keep the two flags in sync: the vendor middleware checks `is_active`,
        // while the admin UI still toggles `status`.
        if (array_key_exists('status', $data)) {
            $data['is_active'] = $data['status'] === 'active';
        } elseif (array_key_exists('is_active', $data)) {
            $data['status'] = $data['is_active'] ? 'active' : 'inactive';
        }

        $user->update($data);

        return back()->with('success', 'Account updated.');
    }

    public function destroy(User $user)
    {
        $user->delete();

        return back()->with('success', 'Account removed.');
    }
}
