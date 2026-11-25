<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

use App\Models\User;

class StoreController extends Controller
{
    public function index()
    {
        $stores = Store::with(['menuItems:id,store_id,name', 'vendor:id,name'])
            ->withCount('orders')
            ->withAvg('ratings', 'rating')
            ->orderBy('name')
            ->get();

        $vendors = User::whereIn('role', ['vendor', 'vendor_admin'])->get(['id', 'name']);

        return Inertia::render('Admin/Stores/Index', [
            'stores' => $stores,
            'vendors' => $vendors,
        ]);
    }

    public function store(Request $request)
    {
        set_time_limit(120);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_open' => ['required', 'boolean'],
            'vendor_id' => ['nullable', 'exists:users,id'],
            'vendor_name' => ['required_without:vendor_id', 'nullable', 'string', 'max:255'],
            'vendor_email' => ['required_without:vendor_id', 'nullable', 'email', 'max:255', 'unique:users,email'],
            'vendor_password' => ['required_without:vendor_id', 'nullable', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($data) {
            $slugBase = Str::slug($data['name']);
            $slug = $slugBase;
            $suffix = 2;

            while (Store::where('slug', $slug)->exists()) {
                $slug = $slugBase.'-'.$suffix;
                $suffix++;
            }

            $store = Store::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'is_open' => $data['is_open'],
                'slug' => $slug,
            ]);

            if (! empty($data['vendor_id'])) {
                $vendor = User::whereKey($data['vendor_id'])
                    ->whereIn('role', ['vendor', 'vendor_admin'])
                    ->firstOrFail();
                $vendor->update(['store_id' => $store->id]);
                $store->update(['vendor_id' => $vendor->id]);

                return;
            }

            $vendor = User::create([
                'name' => $data['vendor_name'],
                'email' => $data['vendor_email'],
                'password' => Hash::make($data['vendor_password']),
                'role' => 'vendor',
                'store_id' => $store->id,
                'status' => 'active',
                'is_active' => true,
                'face_verified' => false,
                'email_verified_at' => now(),
            ]);

            $store->update(['vendor_id' => $vendor->id]);
        });

        return redirect()->route('admin.stores.index')
            ->with('success', 'Store and vendor account created successfully.');
    }

    public function update(Request $request, Store $store)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_open' => ['sometimes', 'boolean'],
            'vendor_id' => ['nullable', 'exists:users,id'],
        ]);

        DB::transaction(function () use ($request, $store, $data) {
            $previousVendor = $store->vendor;

            if (array_key_exists('name', $data)) {
                $slugBase = Str::slug($data['name']);
                $slug = $slugBase;
                $suffix = 2;

                while (Store::where('slug', $slug)->where('id', '!=', $store->id)->exists()) {
                    $slug = $slugBase.'-'.$suffix;
                    $suffix++;
                }
                $data['slug'] = $slug;
            }

            $store->update($data);

            if (array_key_exists('vendor_id', $data)) {
                if ($data['vendor_id']) {
                    $vendor = User::whereKey($data['vendor_id'])
                        ->whereIn('role', ['vendor', 'vendor_admin'])
                        ->firstOrFail();
                    if ($previousVendor && $previousVendor->id !== $vendor->id) {
                        $previousVendor->update(['store_id' => null]);
                    }
                    $vendor->update(['store_id' => $store->id]);
                } elseif ($previousVendor) {
                    $previousVendor->update(['store_id' => null]);
                }
            }
        });

        return redirect()->back()->with('success', 'Store updated successfully.');
    }

    public function destroy(Store $store)
    {
        $store->delete();

        return redirect()->back()->with('success', 'Store deleted successfully.');
    }
}
