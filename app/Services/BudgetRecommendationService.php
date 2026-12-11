<?php

namespace App\Services;

use Illuminate\Support\Collection;

class BudgetRecommendationService
{
    /**
     * Find the fullest stock-limited combination from one store.
     * The calculation is exact up to PHP 2,000; higher budgets are bounded so
     * an unusually large request cannot allocate an unbounded DP table.
     *
     * @return array{items: array, subtotal: float, remaining: float, calculation_limited: bool}
     */
    public function recommend(Collection $items, float $budget): array
    {
        $items = $items->values()->filter(fn ($item) =>
            (bool) ($item->is_available ?? false)
            && (int) ($item->current_stock ?? 0) > 0
            && in_array((string) ($item->status ?? ''), ['fresh', 'active'], true)
            && (bool) ($item->store?->is_open ?? false)
        )->values();
        $requestedCents = (int) round($budget * 100);
        $limit = min($requestedCents, 200000);
        $calculationLimited = $requestedCents > $limit;
        $reachable = array_fill(0, $limit + 1, false);
        $parentSum = [];
        $parentChunk = [];
        $chunks = [];
        $reachable[0] = true;

        foreach ($items as $index => $item) {
            $price = (int) round(((float) $item->price) * 100);
            $stock = max(0, (int) $item->current_stock);
            if ($price < 1 || $stock < 1 || $price > $limit) continue;

            for ($remainingStock = $stock, $power = 1; $remainingStock > 0; $power *= 2) {
                $quantity = min($power, $remainingStock);
                $remainingStock -= $quantity;
                $weight = $price * $quantity;
                $chunkId = count($chunks);
                $chunks[$chunkId] = ['index' => $index, 'quantity' => $quantity];

                for ($spent = $limit; $spent >= $weight; $spent--) {
                    if (!$reachable[$spent] && $reachable[$spent - $weight]) {
                        $reachable[$spent] = true;
                        $parentSum[$spent] = $spent - $weight;
                        $parentChunk[$spent] = $chunkId;
                    }
                }
            }
        }

        $subtotalCents = $limit;
        while ($subtotalCents > 0 && !$reachable[$subtotalCents]) $subtotalCents--;

        $quantities = [];
        for ($spent = $subtotalCents; $spent > 0 && isset($parentChunk[$spent]); $spent = $parentSum[$spent]) {
            $chunk = $chunks[$parentChunk[$spent]];
            $quantities[$chunk['index']] = ($quantities[$chunk['index']] ?? 0) + $chunk['quantity'];
        }

        $selected = [];
        foreach ($items->values() as $index => $item) {
            $quantity = $quantities[$index] ?? 0;
            if ($quantity === 0) continue;
            $priceCents = (int) round(((float) $item->price) * 100);
            $selected[] = [
                'id' => $item->id,
                'name' => $item->name,
                'quantity' => $quantity,
                'price' => $priceCents / 100,
                'unit_price' => $priceCents / 100,
                'line_total' => ($priceCents * $quantity) / 100,
                'image' => $item->image,
                'store_name' => $item->store?->name,
                'store_slug' => $item->store?->slug,
            ];
        }

        return [
            'items' => $selected,
            'subtotal' => (float) ($subtotalCents / 100),
            'remaining' => (float) (($requestedCents - $subtotalCents) / 100),
            'calculation_limited' => $calculationLimited,
        ];
    }
}
