<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'status' => $request->string('status')->toString(),
            'method' => $request->string('method')->toString(),
            'search' => $request->string('search')->toString(),
        ];

        try {
            $query = Payment::query()
                ->with([
                    'order:id,order_number,user_id,customer_name,total_amount,payment_status',
                    'order.user:id,name,first_name,middle_name,last_name',
                ]);

            if ($filters['status'] !== '') {
                $query->where('status', $filters['status']);
            }

            if ($filters['method'] !== '') {
                $query->where('method', $filters['method']);
            }

            if ($filters['search'] !== '') {
                $search = $filters['search'];
                $query->where(function ($sub) use ($search) {
                    $sub->where('reference_number', 'like', "%{$search}%")
                        ->orWhere('account_number', 'like', "%{$search}%")
                        ->orWhereHas('order', function ($order) use ($search) {
                            $order->where('order_number', 'like', "%{$search}%")
                                ->orWhere('customer_name', 'like', "%{$search}%");
                        });
                });
            }

            $payments = $query->latest()->paginate(20)->withQueryString();

            $stats = [
                'total' => Payment::count(),
                'paid' => Payment::where('status', Payment::STATUS_PAID)->count(),
                'pending' => Payment::where('status', Payment::STATUS_PENDING)->count(),
                'failed' => Payment::where('status', Payment::STATUS_FAILED)->count(),
                'collected' => (float) Payment::where('status', Payment::STATUS_PAID)->sum('amount'),
            ];

            return Inertia::render('Admin/Payments/Index', [
                'payments' => $payments,
                'stats' => $stats,
                'filters' => $filters,
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Admin payments listing failed', ['message' => $e->getMessage()]);

            return Inertia::render('Admin/Payments/Index', [
                'payments' => [
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'total' => 0,
                    'links' => [],
                ],
                'stats' => ['total' => 0, 'paid' => 0, 'pending' => 0, 'failed' => 0, 'collected' => 0],
                'filters' => $filters,
                'error' => 'We could not load payments right now. Please try again.',
            ]);
        }
    }
}
