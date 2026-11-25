<?php
namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_add_stock_increases_quantity_and_creates_history(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'is_active' => true, 'status' => 'active']);
        $store = Store::create([
            'name' => 'Test Store',
            'slug' => 'test-store',
            'is_open' => true,
            'vendor_id' => $vendor->id,
        ]);
        $vendor->update(['store_id' => $store->id]);
        $menu = MenuItem::create([
            'store_id' => $store->id,
            'name' => 'Test Item',
            'price' => 50,
            'current_stock' => 50,
            'is_available' => true,
        ]);

        $this->actingAs($vendor)
            ->post(route('vendor.inventory.adjust', $menu), [
                'direction' => 'in',
                'quantity' => 20,
            ])
            ->assertSessionHasNoErrors();

        $menu->refresh();
        $this->assertSame(70, (int) $menu->current_stock);
        $this->assertDatabaseHas('stock_adjustments', [
            'menu_item_id' => $menu->id,
            'vendor_id' => $vendor->id,
            'quantity' => 20,
            'previous_quantity' => 50,
            'new_quantity' => 70,
        ]);
    }

    public function test_stock_quantity_must_be_positive_whole_number(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'is_active' => true, 'status' => 'active']);
        $store = Store::create([
            'name' => 'Test Store',
            'slug' => 'test-store',
            'is_open' => true,
            'vendor_id' => $vendor->id,
        ]);
        $vendor->update(['store_id' => $store->id]);
        $menu = MenuItem::create([
            'store_id' => $store->id,
            'name' => 'Test Item',
            'price' => 50,
            'current_stock' => 50,
            'is_available' => true,
        ]);

        foreach ([0, -1, 'abc', '1.5', ''] as $quantity) {
            $this->actingAs($vendor)
                ->post(route('vendor.inventory.adjust', $menu), [
                    'direction' => 'in',
                    'quantity' => $quantity,
                ])
                ->assertSessionHasErrors('quantity');
        }

        $menu->refresh();
        $this->assertSame(50, (int) $menu->current_stock);
    }

    public function test_vendor_cannot_adjust_another_store_item(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'is_active' => true, 'status' => 'active']);
        $vendorStore = Store::create([
            'name' => 'Owned Store',
            'slug' => 'owned-store',
            'is_open' => true,
            'vendor_id' => $vendor->id,
        ]);
        $vendor->update(['store_id' => $vendorStore->id]);

        $otherStore = Store::create([
            'name' => 'Other Store',
            'slug' => 'other-store',
            'is_open' => true,
        ]);
        $menu = MenuItem::create([
            'store_id' => $otherStore->id,
            'name' => 'Other Item',
            'price' => 50,
            'current_stock' => 50,
            'is_available' => true,
        ]);

        $this->actingAs($vendor)
            ->post(route('vendor.inventory.adjust', $menu), [
                'direction' => 'in',
                'quantity' => 20,
            ])
            ->assertForbidden();
    }
}
