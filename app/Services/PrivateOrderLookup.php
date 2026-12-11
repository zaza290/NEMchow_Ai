<?php

namespace App\Services;

class PrivateOrderLookup
{
    /** Query only through the authenticated user's own Eloquent relationship. */
    public function recentFor($user): array
    {
        if (!$user) return [];

        return $user->orders()->with('store:id,name')->latest()->limit(3)
            ->get(['id', 'order_number', 'status', 'total_amount', 'store_id', 'created_at'])->all();
    }
}
