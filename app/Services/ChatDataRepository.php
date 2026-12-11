<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Store;

class ChatDataRepository
{
    public function stores(): array
    {
        return Store::query()->orderByDesc('is_open')->orderBy('name')
            ->get(['id', 'name', 'slug', 'description', 'opening_hours', 'is_open'])
            ->map(fn (Store $store) => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
                'description' => $store->description,
                'opening_hours' => $store->opening_hours,
                'is_open' => (bool) $store->is_open,
            ])
            ->all();
    }

    /** Store-level reviews only; item reviews also carry store_id. */
    public function ratedStores(): array
    {
        $storeReviews = fn ($query) => $query->whereNull('menu_item_id');

        return Store::query()
            ->withAvg(['ratings as store_rating_average' => $storeReviews], 'rating')
            ->withCount(['ratings as store_rating_count' => $storeReviews])
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'is_open'])
            ->map(fn (Store $store) => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
                'is_open' => (bool) $store->is_open,
                'average_rating' => $store->store_rating_average === null ? null : (float) $store->store_rating_average,
                'rating_count' => (int) $store->store_rating_count,
            ])
            ->all();
    }

    public function availableItems(?float $budget = null)
    {
        return MenuItem::query()->purchasable()
            ->whereHas('store', fn ($query) => $query->where('is_open', true))
            ->with('store:id,name,slug,is_open')
            ->withAvg('ratings', 'rating')
            ->withCount('ratings')
            ->when($budget !== null, fn ($query) => $query->where('price', '<=', $budget))
            ->orderBy('price')->get();
    }

    public function matchingAvailableItems(string $question)
    {
        $tokens = collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($question)) ?: [])
            ->filter(fn ($token) => mb_strlen($token) >= 3)
            ->reject(fn ($token) => in_array($token, [
                'what', 'which', 'where', 'does', 'have', 'sell', 'offer', 'store', 'stores', 'shop',
                'menu', 'food', 'item', 'items', 'available', 'availability', 'price', 'prices', 'cost',
                'much', 'recommend', 'suggest', 'please', 'show', 'tell', 'about', 'there', 'from',
                'right', 'now', 'today', 'currently', 'here', 'nemsu', 'tandag', 'campus', 'cheapest', 'affordable',
            ], true))
            ->unique()->values();

        $items = $this->availableItems();
        if ($tokens->isEmpty()) return $items;

        $scored = $items->map(function (MenuItem $item) use ($tokens) {
            $itemText = mb_strtolower($item->name);
            $storeText = mb_strtolower((string) $item->store?->name);
            $itemMatches = $tokens->filter(fn ($token) => str_contains($itemText, $token))->count();
            $storeMatches = $tokens->filter(fn ($token) => str_contains($storeText, $token))->count();
            return [
                'item' => $item,
                'score' => $itemMatches * 2 + $storeMatches,
                'item_matches' => $itemMatches,
                'store_matches' => $storeMatches,
            ];
        });
        $hasItemMatch = $scored->contains(fn ($entry) => $entry['item_matches'] > 0);
        $hasItemAndStoreMatch = $scored->contains(fn ($entry) => $entry['item_matches'] > 0 && $entry['store_matches'] > 0);
        $storeTokens = $tokens->filter(fn ($token) => $scored->contains(
            fn ($entry) => str_contains(mb_strtolower((string) $entry['item']->store?->name), $token)
        ));
        $hasOtherQueryTerms = $tokens->diff($storeTokens)->isNotEmpty();

        return $scored
            ->filter(function ($entry) use ($hasItemMatch, $hasItemAndStoreMatch, $hasOtherQueryTerms) {
                if ($hasItemAndStoreMatch) return $entry['item_matches'] > 0 && $entry['store_matches'] > 0;
                if ($hasItemMatch) return $entry['item_matches'] > 0;
                if ($hasOtherQueryTerms) return false;
                return $entry['store_matches'] > 0;
            })
            ->sortByDesc('score')->pluck('item')->values();
    }
}
