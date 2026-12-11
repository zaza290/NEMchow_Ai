<?php

namespace Tests\Unit;

use App\Services\BudgetRecommendationService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class BudgetRecommendationServiceTest extends TestCase
{
    public function test_calculates_stock_limited_quantities_subtotal_and_remainder(): void
    {
        $result = app(BudgetRecommendationService::class)->recommend(new Collection([
            $this->item(1, 'Rice meal', 30, 2),
            $this->item(2, 'Juice', 20, 1),
        ]), 50);

        $this->assertSame(50.0, $result['subtotal']);
        $this->assertSame(0.0, $result['remaining']);
        $this->assertEqualsCanonicalizing([['Rice meal', 1], ['Juice', 1]], array_map(fn ($item) => [$item['name'], $item['quantity']], $result['items']));
    }

    public function test_excludes_unavailable_closed_store_and_zero_stock_items(): void
    {
        $unavailable = $this->item(1, 'Unavailable', 10, 10);
        $unavailable->is_available = false;
        $closed = $this->item(2, 'Closed store', 10, 10);
        $closed->store->is_open = false;
        $outOfStock = $this->item(3, 'Out of stock', 10, 0);

        $result = app(BudgetRecommendationService::class)->recommend(new Collection([$unavailable, $closed, $outOfStock]), 50);

        $this->assertSame([], $result['items']);
        $this->assertSame(0.0, $result['subtotal']);
        $this->assertSame(50.0, $result['remaining']);
    }

    private function item(int $id, string $name, float $price, int $stock): object
    {
        return (object) [
            'id' => $id, 'name' => $name, 'price' => $price, 'current_stock' => $stock,
            'is_available' => true, 'status' => 'fresh', 'image' => null,
            'store' => (object) ['id' => 1, 'name' => 'Open store', 'slug' => 'open-store', 'is_open' => true],
        ];
    }
}
