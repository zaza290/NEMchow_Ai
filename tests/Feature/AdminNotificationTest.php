<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_notifications_show_recent_pending_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['name' => 'Menu Customer']);
        $store = Store::create([
            'name' => 'Campus Kitchen',
            'slug' => 'campus-kitchen',
            'is_open' => true,
        ]);

        Order::create([
            'user_id' => $customer->id,
            'store_id' => $store->id,
            'order_number' => 'NCA-PENDING-1',
            'status' => Order::STATUS_PENDING,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'total_amount' => 80,
            'delivery_address' => 'Main campus',
            'contact_phone' => '09170000000',
        ]);
        Order::create([
            'user_id' => $customer->id,
            'store_id' => $store->id,
            'order_number' => 'NCA-COMPLETE-1',
            'status' => Order::STATUS_DELIVERED,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'total_amount' => 50,
            'delivery_address' => 'Main campus',
            'contact_phone' => '09170000000',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('adminNotifications.pending_count', 1)
                ->has('adminNotifications.pending_orders', 1)
                ->where('adminNotifications.pending_orders.0.order_number', 'NCA-PENDING-1')
                ->where('adminNotifications.pending_orders.0.customer_name', 'Menu Customer')
                ->where('adminNotifications.pending_orders.0.store_name', 'Campus Kitchen')
            );
    }
}
