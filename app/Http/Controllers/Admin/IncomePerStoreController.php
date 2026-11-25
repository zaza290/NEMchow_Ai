<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\Order;
use Inertia\Inertia;

class IncomePerStoreController extends Controller
{
    public function index()
    {
        // One grouped query instead of a SUM() per store (was an N+1).
        $aggregates = Order::where('payment_status', 'paid')
            ->selectRaw('store_id, SUM(total_amount) as total_income, COUNT(*) as order_count')
            ->groupBy('store_id')
            ->get()
            ->keyBy('store_id');

        $incomePerStore = Store::select('id', 'name')
            ->orderBy('name')
            ->get()
            ->map(function ($store) use ($aggregates) {
                $row = $aggregates->get($store->id);

                return [
                    'store_id' => $store->id,
                    'store_name' => $store->name,
                    'total_income' => (float) ($row->total_income ?? 0),
                    'order_count' => (int) ($row->order_count ?? 0),
                ];
            })
            ->sortByDesc('total_income')
            ->values();

        $totalIncomeAllStores = $incomePerStore->sum('total_income');
        $totalStores = $incomePerStore->count();
        $highestEarningStore = $incomePerStore->first();
        $averageIncomePerStore = $totalStores > 0 ? $totalIncomeAllStores / $totalStores : 0;

        return Inertia::render('Admin/IncomePerStore/Index', [
            'income_per_store' => $incomePerStore,
            'summary' => [
                'total_income_all_stores' => $totalIncomeAllStores,
                'total_stores' => $totalStores,
                'highest_earning_store' => $highestEarningStore,
                'average_income_per_store' => $averageIncomePerStore,
            ],
        ]);
    }
}
