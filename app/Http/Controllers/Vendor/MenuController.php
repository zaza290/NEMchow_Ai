<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Concerns\ValidatesImageUploads;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Vendor\Concerns\ResolvesVendorStore;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Menu management for a single store: create/edit items, prices, images and
 * the availability toggle. Scoped to the vendor's own store only.
 */
class MenuController extends Controller
{
    use ResolvesVendorStore;
    use ValidatesImageUploads;

    public function index(Request $request)
    {
        $store = $this->vendorStore($request);

        return Inertia::render('Vendor/Menu/Index', [
            'store' => $store->only(['id', 'name']),
            'menuItems' => $store->menuItems()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $store = $this->vendorStore($request);

        $data = $this->validated($request, true);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('menu-items', 'public');
        }

        $data['store_id'] = $store->id;
        $data['status'] = 'fresh';

        MenuItem::create($data);

        return back()->with('success', 'Menu item created.');
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $this->assertOwned($request, $menuItem);

        $data = $this->validated($request, false);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('menu-items', 'public');
        }

        $menuItem->update($data);

        return back()->with('success', 'Menu item updated.');
    }

    public function toggleAvailability(Request $request, MenuItem $menuItem)
    {
        $this->assertOwned($request, $menuItem);

        $menuItem->update(['is_available' => ! $menuItem->is_available]);

        return back()->with('success', $menuItem->is_available
            ? "{$menuItem->name} is now available."
            : "{$menuItem->name} has been hidden.");
    }

    public function destroy(Request $request, MenuItem $menuItem)
    {
        $this->assertOwned($request, $menuItem);

        $menuItem->delete();

        return back()->with('success', 'Menu item deleted.');
    }

    private function validated(Request $request, bool $creating): array
    {
        // The image rules are only added when a file was actually uploaded, so
        // an empty file input can never reach Symfony's MIME guesser (see
        // ValidatesImageUploads for the full explanation).
        return $request->validate(array_merge([
            'name' => ($creating ? 'required' : 'sometimes').'|string|max:255',
            'description' => 'nullable|string',
            'price' => ($creating ? 'required' : 'sometimes').'|numeric|min:0',
            'current_stock' => 'nullable|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
            'is_available' => 'nullable|boolean',
        ], $this->imageRules($request)));
    }

    private function assertOwned(Request $request, MenuItem $menuItem): void
    {
        $store = $this->vendorStore($request);

        abort_unless((int) $menuItem->store_id === (int) $store->id, 403);
    }
}
