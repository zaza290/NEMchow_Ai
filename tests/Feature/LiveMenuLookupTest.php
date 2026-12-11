<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Store;
use App\Services\ChatDataRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveMenuLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_named_item_lookup_uses_only_purchasable_items_and_matches_the_requested_store(): void
    {
        $cafe = Store::create(['name' => 'Campus Cafe', 'slug' => 'campus-cafe', 'is_open' => true]);
        $canteen = Store::create(['name' => 'Main Canteen', 'slug' => 'main-canteen', 'is_open' => true]);
        $closedStore = Store::create(['name' => 'Closed Cafe', 'slug' => 'closed-cafe', 'is_open' => false]);
        $this->menuItem($cafe, 'Siomai');
        $this->menuItem($canteen, 'Siomai');
        $this->menuItem($closedStore, 'Siomai');
        $this->menuItem($cafe, 'Unavailable Sisig', ['current_stock' => 0]);

        $items = app(ChatDataRepository::class)->matchingAvailableItems('Does Campus Cafe offer siomai?');

        $this->assertSame(['Campus Cafe'], $items->map(fn (MenuItem $item) => $item->store->name)->unique()->values()->all());
        $this->assertSame(['Siomai'], $items->pluck('name')->all());
    }

    public function test_missing_named_item_returns_no_matches_and_general_menu_query_lists_available_items(): void
    {
        $store = Store::create(['name' => 'Campus Cafe', 'slug' => 'campus-cafe', 'is_open' => true]);
        $this->menuItem($store, 'Chicken Rice');

        $repository = app(ChatDataRepository::class);

        $this->assertTrue($repository->matchingAvailableItems('What is the price of dragon fruit?')->isEmpty());
        $this->assertSame(['Chicken Rice'], $repository->matchingAvailableItems('What food is available right now?')->pluck('name')->all());
    }

    private function menuItem(Store $store, string $name, array $overrides = []): void
    {
        MenuItem::create(array_merge([
            'store_id' => $store->id,
            'name' => $name,
            'price' => 35,
            'current_stock' => 5,
            'is_available' => true,
            'status' => 'fresh',
        ], $overrides));
    }
}
