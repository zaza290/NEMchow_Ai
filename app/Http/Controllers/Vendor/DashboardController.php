<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Vendor\Concerns\ResolvesVendorStore;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    use ResolvesVendorStore;

    public function index(Request $request)
    {
        $store = $this->vendorStore($request);

        $orders = Order::where('store_id', $store->id);

        $stats = [
            'todays_sales' => (float) (clone $orders)
                ->whereDate('created_at', today())
                ->where('payment_status', 'paid')
                ->sum('total_amount'),
            'total_orders' => (clone $orders)->count(),
            'pending_orders' => (clone $orders)
                ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready'])
                ->count(),
            'low_stock_count' => $store->menuItems()
                ->where('current_stock', '>', 0)
                ->whereColumn('current_stock', '<=', 'low_stock_threshold')
                ->count(),
            'out_of_stock_count' => $store->menuItems()->where('current_stock', '<=', 0)->count(),
            'menu_items_count' => $store->menuItems()->count(),
            'average_rating' => round($store->ratings()->avg('rating') ?? 0, 1),
        ];

        $lowStockItems = $store->menuItems()
            ->whereColumn('current_stock', '<=', 'low_stock_threshold')
            ->orderBy('current_stock')
            ->take(8)
            ->get(['id', 'name', 'current_stock', 'low_stock_threshold']);

        $recentOrders = Order::with(['orderItems.menuItem:id,name'])
            ->where('store_id', $store->id)
            ->latest()
            ->take(8)
            ->get();

        // Last 7 days of paid sales for the mini trend chart.
        $rows = Order::where('store_id', $store->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as day, SUM(total_amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $salesTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $salesTrend[] = [
                'label' => $date->format('D'),
                'amount' => (float) ($rows[$date->toDateString()] ?? 0),
            ];
        }

        return Inertia::render('Vendor/Dashboard', [
            'store' => $store->only(['id', 'name', 'is_open', 'opening_hours', 'description']),
            'stats' => $stats,
            'low_stock_items' => $lowStockItems,
            'recent_orders' => $recentOrders,
            'sales_trend' => $salesTrend,
        ]);
    }
}
