<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Concerns\ValidatesImageUploads;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Vendor\Concerns\ResolvesVendorStore;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Store profile / settings for the signed-in vendor: name, description,
 * opening hours, image and the open/closed toggle.
 */
class SettingController extends Controller
{
    use ResolvesVendorStore;
    use ValidatesImageUploads;

    public function index(Request $request)
    {
        $store = $this->vendorStore($request);

        return Inertia::render('Vendor/Settings/Index', [
            'store' => $store->only(['id', 'name', 'slug', 'description', 'image', 'is_open', 'opening_hours']),
        ]);
    }

    public function update(Request $request)
    {
        $store = $this->vendorStore($request);

        // Image rules are only applied when a logo file was really uploaded
        // (see ValidatesImageUploads).
        $data = $request->validate(array_merge([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'opening_hours' => 'nullable|string|max:255',
            'is_open' => 'boolean',
        ], $this->imageRules($request)));

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('stores', 'public');
        }

        if (array_key_exists('name', $data) && $data['name'] !== $store->name) {
            $data['slug'] = Str::slug($data['name']).'-'.$store->id;
        }

        $store->update($data);

        return back()->with('success', 'Store profile updated.');
    }
}
