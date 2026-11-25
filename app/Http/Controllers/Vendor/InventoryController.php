<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Vendor\Concerns\ResolvesVendorStore;
use App\Models\MenuItem;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Inventory for a single store: stock levels, stock in/out, and the
 * low-stock warnings. Every query is scoped to the vendor's own store.
 */
class InventoryController extends Controller
{
    use ResolvesVendorStore;

    public function index(Request $request)
    {
        $store = $this->vendorStore($request);

        $items = $store->menuItems()->orderBy('name')->get();

        $summary = [
            'total_items' => $items->count(),
            'in_stock' => $items->where('current_stock', '>', 0)->count(),
            'low_stock' => $items->where('current_stock', '>', 0)
                ->filter(fn ($i) => $i->current_stock <= $i->low_stock_threshold)->count(),
            'out_of_stock' => $items->where('current_stock', '<=', 0)->count(),
            'stock_value' => (float) $items->sum(fn ($i) => $i->current_stock * $i->price),
        ];

        return Inertia::render('Vendor/Inventory/Index', [
            'store' => $store->only(['id', 'name']),
            'items' => $items,
            'summary' => $summary,
            'stock_history' => StockAdjustment::with([
                    'menuItem:id,name',
                    'vendor:id,name,first_name,last_name',
                ])
                ->where('store_id', $store->id)
                ->latest()
                ->limit(25)
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $store = $this->vendorStore($request);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'current_stock' => 'nullable|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
        ]);

        $store->menuItems()->create([
            'name' => $data['name'],
            'price' => $data['price'],
            'current_stock' => $data['current_stock'] ?? 0,
            'low_stock_threshold' => $data['low_stock_threshold'] ?? 5,
            'is_available' => true,
            'status' => 'fresh',
        ]);

        return back()->with('success', 'Inventory item added.');
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $this->assertOwned($request, $menuItem);

        $data = $request->validate([
            'current_stock' => 'sometimes|integer|min:0',
            'low_stock_threshold' => 'sometimes|integer|min:0',
            'is_available' => 'sometimes|boolean',
        ]);

        $menuItem->update($data);

        return back()->with('success', 'Inventory updated.');
    }

    /**
     * Stock in / stock out: applies a signed delta to current_stock and never
     * lets the value fall below zero.
     */
    public function adjust(Request $request, MenuItem $menuItem)
    {
        $this->assertOwned($request, $menuItem);

        $data = $request->validate([
            'direction' => 'required|in:in,out',
            'quantity' => 'required|integer|min:1|max:2147483647',
        ], [
            'quantity.required' => 'Enter a quantity greater than zero.',
            'quantity.integer' => 'Quantity must be a positive whole number.',
            'quantity.min' => 'Quantity must be a positive whole number.',
            'quantity.max' => 'Quantity is too large.',
        ]);

        $newStock = DB::transaction(function () use ($request, $menuItem, $data) {
            $lockedItem = MenuItem::whereKey($menuItem->id)->lockForUpdate()->firstOrFail();
            $store = $this->vendorStore($request);

            abort_unless((int) $lockedItem->store_id === (int) $store->id, 403);

            $previousStock = (int) $lockedItem->current_stock;
            $quantity = (int) $data['quantity'];
            $delta = $data['direction'] === 'in' ? $quantity : -$quantity;
            $newStock = max(0, $previousStock + $delta);

            $lockedItem->update(['current_stock' => $newStock]);

            StockAdjustment::create([
                'store_id' => $store->id,
                'menu_item_id' => $lockedItem->id,
                'vendor_id' => $request->user()->id,
                'direction' => $data['direction'],
                'quantity' => $quantity,
                'previous_quantity' => $previousStock,
                'new_quantity' => $newStock,
            ]);

            return $newStock;
        });

        $verb = $data['direction'] === 'in' ? 'in' : 'out';

        return back()->with('success', "Stock {$verb}: {$menuItem->name} is now at {$newStock}.");
    }

    public function destroy(Request $request, MenuItem $menuItem)
    {
        $this->assertOwned($request, $menuItem);

        $menuItem->delete();

        return back()->with('success', 'Item removed from inventory.');
    }

    private function assertOwned(Request $request, MenuItem $menuItem): void
    {
        $store = $this->vendorStore($request);

        abort_unless((int) $menuItem->store_id === (int) $store->id, 403);
    }
}
