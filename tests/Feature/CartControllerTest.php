<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\MenuItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_add_and_update_cart_quantity(): void
    {
        $customer = User::factory()->create();
        $item = $this->createMenuItem();

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'menu_item_id' => $item->id,
                'quantity' => 2,
            ])
            ->assertOk();

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'menu_item_id' => $item->id,
            'quantity' => 2,
        ]);

        // Quantity is an absolute value, not an increment.
        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'menu_item_id' => $item->id,
                'quantity' => 4,
            ])
            ->assertOk();

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'menu_item_id' => $item->id,
            'quantity' => 4,
        ]);

        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_customer_cannot_add_more_than_available_stock(): void
    {
        $customer = User::factory()->create();
        $item = $this->createMenuItem(['current_stock' => 5]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'menu_item_id' => $item->id,
                'quantity' => 6,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'menu_item_id' => $item->id,
        ]);
    }

    public function test_customer_can_remove_cart_item_using_zero_quantity(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $item = $this->createMenuItem();

        $customerCart = CartItem::create([
            'user_id' => $customer->id,
            'menu_item_id' => $item->id,
            'quantity' => 2,
        ]);

        CartItem::create([
            'user_id' => $otherCustomer->id,
            'menu_item_id' => $item->id,
            'quantity' => 3,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.store'), [
                'menu_item_id' => $item->id,
                'quantity' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('removed', true);

        $this->assertDatabaseMissing('cart_items', [
            'id' => $customerCart->id,
        ]);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $otherCustomer->id,
            'menu_item_id' => $item->id,
            'quantity' => 3,
        ]);
    }

    public function test_customer_can_update_cart_item_quantity_by_id(): void
    {
        $customer = User::factory()->create();
        $item = $this->createMenuItem();

        $cartItem = CartItem::create([
            'user_id' => $customer->id,
            'menu_item_id' => $item->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->patch(route('cart.update', $cartItem->id), [
                'quantity' => 3,
            ])
            ->assertOk();

        $this->assertDatabaseHas('cart_items', [
            'id' => $cartItem->id,
            'quantity' => 3,
        ]);
    }

    public function test_customer_can_view_only_their_own_cart(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();

        $item = $this->createMenuItem();
        $otherItem = $this->createMenuItem([
            'name' => 'Other Customer Item',
        ]);

        CartItem::create([
            'user_id' => $customer->id,
            'menu_item_id' => $item->id,
            'quantity' => 2,
        ]);

        CartItem::create([
            'user_id' => $otherCustomer->id,
            'menu_item_id' => $otherItem->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.menu_item.id', $item->id)
            ->assertJsonPath('0.menu_item.store.id', $item->store_id);
    }

    public function test_customer_can_clear_only_their_own_cart(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();

        $item = $this->createMenuItem();
        $otherItem = $this->createMenuItem([
            'name' => 'Other Customer Item',
        ]);

        CartItem::create([
            'user_id' => $customer->id,
            'menu_item_id' => $item->id,
            'quantity' => 2,
        ]);

        CartItem::create([
            'user_id' => $otherCustomer->id,
            'menu_item_id' => $otherItem->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->delete(route('cart.clear'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
        ]);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $otherCustomer->id,
            'menu_item_id' => $otherItem->id,
            'quantity' => 1,
        ]);
    }

    private function createMenuItem(array $overrides = []): MenuItem
    {
        $store = Store::create([
            'name' => 'Cart Test Store',
            'slug' => 'cart-test-store-' . uniqid(),
            'is_open' => true,
        ]);

        return MenuItem::create(array_merge([
            'store_id' => $store->id,
            'name' => 'Cart Test Item',
            'price' => 25,
            'current_stock' => 5,
            'is_available' => true,
        ], $overrides));
    }
}
