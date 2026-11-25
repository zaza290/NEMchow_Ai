<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Models\Store;
use App\Models\MenuItem;
use App\Models\DailyStoreSale;
use App\Models\WasteLog;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Global Analytics
        $today = now()->toDateString();

        $dailyRevenueAllStores = DailyStoreSale::where('date', $today)->sum('revenue');
        $dailyWasteAllStores = WasteLog::where('date', $today)->sum('lost_profit');

        // 2. Live Potential Waste (Unsold items current stock * price)
        $livePotentialWaste = MenuItem::whereIn('status', ['fresh', 'active'])->sum(DB::raw('current_stock * price'));

        // UNIFIED: Aggregate stats without store filtering
        // Was 6 separate SUM queries (one per month); now a single grouped query.
        $startOfWindow = now()->startOfMonth()->subMonths(5);

        $revenueByMonth = Order::where('payment_status', 'paid')
            ->where('created_at', '>=', $startOfWindow)
            ->selectRaw("to_char(created_at, 'YYYY-MM') as month_key, SUM(total_amount) as total")
            ->groupBy('month_key')
            ->pluck('total', 'month_key');

        $monthlyRevenue = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthlyRevenue[] = [
                'label' => $month->format('M Y'),
                'amount' => (float) ($revenueByMonth[$month->format('Y-m')] ?? 0),
            ];
        }

        // Growth vs previous month
        $current = end($monthlyRevenue)['amount'] ?? 0;
        $prev = $monthlyRevenue[count($monthlyRevenue) - 2]['amount'] ?? 0;

        if ($prev > 0) {
            $growthPercent = round((($current - $prev) / $prev) * 100, 2);
        } else {
            $growthPercent = $current > 0 ? 100 : 0;
        }

        // Low Stock Items (Global)
        $lowStockItems = MenuItem::with('store:id,name')
            ->where('is_available', true)
            ->whereColumn('current_stock', '<=', 'low_stock_threshold')
            ->where('current_stock', '>', 0)
            ->limit(20)
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'total_orders' => Order::count(),
                'pending_orders' => Order::where('status', 'pending')->count(),
                'total_revenue' => Order::where('payment_status', 'paid')->sum('total_amount'),
                'total_users' => User::whereIn('role', ['student', 'faculty', 'user'])->count(),
                'total_stores' => Store::count(),
                'delivered_today' => Order::whereDate('delivered_at', today())->count(),
                'income_growth_percent' => $growthPercent,
                'daily_revenue' => $dailyRevenueAllStores,
                'daily_waste' => $dailyWasteAllStores,
                'live_potential_waste' => $livePotentialWaste,
            ],
            'revenue_trend' => $monthlyRevenue,
            'recent_orders' => Order::with(['user:id,name', 'store:id,name'])
                ->latest()->take(10)->get(),
            'low_stock_items' => $lowStockItems,
            'stores' => Store::select('id', 'name')->orderBy('name')->get(),
        ]);
    }
}
