<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $userId = $request->user()->id;

        $customerOrders = Order::where('user_id', $userId)
            ->whereNotIn('id', function ($query) use ($userId) {
                $query->select('order_id')
                    ->from('customer_hidden_orders')
                    ->where('user_id', $userId);
            });

        $stats = [
            'totalOrders' => (clone $customerOrders)->count(),
            'activeOrders' => (clone $customerOrders)
                ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready'])
                ->count(),
            'completedOrders' => (clone $customerOrders)
                ->where('status', 'delivered')
                ->count(),
            'totalSpent' => (clone $customerOrders)
                ->where('payment_status', 'paid')
                ->sum('total_amount'),
        ];

        $recentOrders = (clone $customerOrders)
            ->with('store:id,name')
            ->latest()
            ->take(5)
            ->get([
                'id',
                'store_id',
                'order_number',
                'status',
                'payment_status',
                'total_amount',
                'created_at',
            ]);

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
        ]);
    }
}