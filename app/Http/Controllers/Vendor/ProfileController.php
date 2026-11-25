<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Vendor\Concerns\ResolvesVendorStore;
use App\Http\Controllers\Concerns\ValidatesImageUploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

/**
 * The vendor's own profile page (personal details + password) and the
 * store summary shown next to it. Logout reuses the shared `logout` route.
 */
class ProfileController extends Controller
{
    use ResolvesVendorStore;
    use ValidatesImageUploads;

    public function edit(Request $request)
    {
        $store = $this->vendorStore($request);

        return Inertia::render('Vendor/Profile/Edit', [
            'store' => $store->only(['id', 'name']),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate(array_merge([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
        ], $this->imageRules($request, 'avatar', ['jpg', 'jpeg', 'png', 'webp'], 4096)));

        if ($request->hasFile('avatar')) {
            if ($user->avatar && ! str_starts_with($user->avatar, 'http')) {
                Storage::disk('public')->delete($user->avatar);
            }

            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', 'Password changed.');
    }
}
