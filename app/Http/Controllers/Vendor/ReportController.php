<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Vendor\Concerns\ResolvesVendorStore;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sales reports for a single store: daily / weekly / monthly summaries with a
 * chart, plus a CSV export. Every figure is scoped to the vendor's own store.
 */
class ReportController extends Controller
{
    use ResolvesVendorStore;

    public function index(Request $request)
    {
        $store = $this->vendorStore($request);
        $filter = $request->get('filter', 'daily');

        [$start, $days] = $this->range($filter);

        $paid = Order::where('store_id', $store->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $start);

        $totalSales = (clone $paid)->sum('total_amount');
        $orderCount = (clone $paid)->count();
        $averageOrder = $orderCount > 0 ? $totalSales / $orderCount : 0;

        $topSellingItems = OrderItem::whereHas('order', function ($query) use ($store, $start) {
            $query->where('store_id', $store->id)
                ->where('payment_status', 'paid')
                ->where('created_at', '>=', $start);
        })
            ->select('menu_item_id', DB::raw('SUM(quantity) as total_quantity'), DB::raw('SUM(subtotal) as total_revenue'))
            ->groupBy('menu_item_id')
            ->orderByDesc('total_quantity')
            ->take(10)
            ->with('menuItem:id,name,price')
            ->get();

        // Trend buckets: one bar per day for daily/weekly, per month for monthly.
        $trend = $this->trend($store->id, $filter, $days);

        return Inertia::render('Vendor/Reports/Index', [
            'store' => $store->only(['id', 'name']),
            'currentFilter' => $filter,
            'stats' => [
                'total_sales' => (float) $totalSales,
                'order_count' => $orderCount,
                'average_order' => round($averageOrder, 2),
                'pending_orders' => Order::where('store_id', $store->id)
                    ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready'])
                    ->count(),
                'top_items' => $topSellingItems,
            ],
            'trend' => $trend,
        ]);
    }

    /**
     * Stream the store's paid orders for the current range as a CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        $store = $this->vendorStore($request);
        $filter = $request->get('filter', 'daily');
        [$start] = $this->range($filter);

        $orders = Order::where('store_id', $store->id)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $start)
            ->with('orderItems.menuItem:id,name')
            ->orderBy('created_at')
            ->get();

        $filename = 'sales-'.$store->id.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Order #', 'Date', 'Customer', 'Type', 'Status', 'Payment', 'Items', 'Total']);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->order_number,
                    $order->created_at->format('Y-m-d H:i'),
                    $order->customer_name ?: optional($order->user)->name,
                    $order->order_type,
                    $order->status,
                    $order->payment_method,
                    $order->orderItems->map(fn ($i) => ($i->menuItem->name ?? 'Item').' x'.$i->quantity)->implode(', '),
                    number_format((float) $order->total_amount, 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{0: \Illuminate\Support\Carbon, 1: int}
     */
    private function range(string $filter): array
    {
        return match ($filter) {
            'weekly' => [now()->startOfWeek(), 7],
            'monthly' => [now()->startOfMonth(), 30],
            default => [now()->startOfDay(), 7],
        };
    }

    /**
     * Build the chart buckets for the selected range.
     */
    private function trend(int $storeId, string $filter, int $days): array
    {
        if ($filter === 'monthly') {
            $rows = Order::where('store_id', $storeId)
                ->where('payment_status', 'paid')
                ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
                ->selectRaw("to_char(created_at, 'YYYY-MM') as bucket, SUM(total_amount) as total")
                ->groupBy('bucket')
                ->pluck('total', 'bucket');

            $trend = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = now()->subMonths($i);
                $trend[] = [
                    'label' => $month->format('M'),
                    'amount' => (float) ($rows[$month->format('Y-m')] ?? 0),
                ];
            }

            return $trend;
        }

        $rows = Order::where('store_id', $storeId)
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->selectRaw('DATE(created_at) as bucket, SUM(total_amount) as total')
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $trend = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $trend[] = [
                'label' => $date->format('D j'),
                'amount' => (float) ($rows[$date->toDateString()] ?? 0),
            ];
        }

        return $trend;
    }
}
