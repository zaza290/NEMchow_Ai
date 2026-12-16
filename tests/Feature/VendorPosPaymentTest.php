<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\User;
use App\Services\PaymongoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class VendorPosPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.paymongo.enabled', true);
        config()->set('services.paymongo.public_key', 'pk_test_mockpublic');
        config()->set('services.paymongo.secret_key', 'sk_test_mocksecret');
    }

    public function test_wallet_pos_sale_waits_for_paymongo_and_does_not_issue_a_receipt(): void
    {
        [$vendor, $store, $item] = $this->vendorWithItem();
        $this->mock(PaymongoService::class)
            ->shouldReceive('createCheckoutSession')
            ->once()
            ->withArgs(fn (...$args) => $args[4] === ['gcash'] && $args[5] === false)
            ->andReturn([
                'id' => 'cs_test_gcash',
                'attributes' => ['checkout_url' => 'https://checkout.paymongo.test/session'],
            ]);

        $response = $this->actingAs($vendor)
            ->withHeader('X-Inertia', 'true')
            ->post(route('vendor.pos.store'), [
                'customer_name' => 'Walk-in Customer One',
                'payment_method' => 'gcash',
                'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
            ]);

        $response->assertStatus(409)
            ->assertHeader('X-Inertia-Location', 'https://checkout.paymongo.test/session');
        $this->withHeader('X-Inertia', '');

        $order = Order::where('order_type', 'walk_in')->firstOrFail();
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('Walk-in Customer One', $order->customer_name);
        $this->assertSame($vendor->id, $order->cashier_id);
        $this->assertNull($order->user_id);
        $this->assertSame('pending', $order->status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => Payment::STATUS_PENDING,
            'checkout_session_id' => 'cs_test_gcash',
        ]);
        $this->assertSame(4, $item->fresh()->current_stock);
        $this->assertSame(0.0, (float) \App\Models\DailyStoreSale::where('store_id', $store->id)->sum('revenue'));
        $this->actingAs($vendor)->get(route('vendor.pos.receipt', $order))->assertNotFound();
    }

    public function test_unverified_wallet_return_does_not_mark_sale_paid_or_show_receipt(): void
    {
        [$vendor, , $item, $order] = $this->startWalletSale('paymaya');
        $paymongo = $this->mock(PaymongoService::class);
        $paymongo->shouldReceive('retrieveCheckoutSession')
            ->once()
            ->with('cs_test_paymaya')
            ->andReturn(['id' => 'cs_test_paymaya', 'attributes' => ['status' => 'active']]);

        $paymongo
            ->shouldReceive('checkoutSessionIsPaid')
            ->once()
            ->with(['id' => 'cs_test_paymaya', 'attributes' => ['status' => 'active']], 500)
            ->andReturn(false);

        $this->actingAs($vendor)
            ->get(route('vendor.pos.payment-success', $order))
            ->assertRedirect(route('vendor.pos.index'))
            ->assertSessionHas('error');

        $order->refresh();
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame(4, $item->fresh()->current_stock);
        $this->actingAs($vendor)->get(route('vendor.pos.receipt', $order))->assertNotFound();
    }

    public function test_verified_wallet_return_marks_sale_paid_and_opens_receipt(): void
    {
        [$vendor, $store, , $order] = $this->startWalletSale('gcash');
        $paymongo = Mockery::mock(PaymongoService::class);
        $paymongo->shouldReceive('retrieveCheckoutSession')
            ->once()
            ->with('cs_test_gcash')
            ->andReturn(['id' => 'cs_test_gcash', 'attributes' => ['status' => 'paid']]);
        $paymongo->shouldReceive('checkoutSessionIsPaid')
            ->once()
            ->andReturn(true);
        $paymongo->shouldReceive('checkoutPaymentReference')
            ->once()
            ->andReturn('pay_test_gcash');
        $this->app->instance(PaymongoService::class, $paymongo);

        $this->actingAs($vendor)
            ->get(route('vendor.pos.payment-success', $order))
            ->assertRedirect(route('vendor.pos.receipt', $order));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => Payment::STATUS_PAID,
            'reference_number' => 'pay_test_gcash',
        ]);
        $this->assertSame(5.0, (float) \App\Models\DailyStoreSale::where('store_id', $store->id)->sum('revenue'));
    }

    public function test_cancelled_wallet_checkout_marks_sale_failed_and_restores_stock(): void
    {
        [$vendor, , $item, $order] = $this->startWalletSale('paymaya');

        $this->actingAs($vendor)
            ->get(route('vendor.pos.payment-cancel', $order))
            ->assertRedirect(route('vendor.pos.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'failed',
            'status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => Payment::STATUS_FAILED,
        ]);
        $this->assertSame(5, $item->fresh()->current_stock);
    }

    public function test_walk_in_checkout_requires_customer_name(): void
    {
        [$vendor, , $item] = $this->vendorWithItem();

        $this->actingAs($vendor)
            ->from(route('vendor.pos.index'))
            ->post(route('vendor.pos.store'), [
                'payment_method' => 'cod',
                'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertSessionHasErrors('customer_name');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_vendor_cannot_process_an_unpaid_wallet_sale(): void
    {
        [$vendor, , , $order] = $this->startWalletSale('gcash');

        $this->actingAs($vendor)
            ->from(route('vendor.orders.index'))
            ->patch(route('vendor.orders.status', $order), ['status' => 'confirmed'])
            ->assertRedirect(route('vendor.orders.index'))
            ->assertSessionHas('error');

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_checkout_verification_requires_a_paid_matching_amount(): void
    {
        $service = new PaymongoService();
        $paidSession = [
            'attributes' => [
                'status' => 'paid',
                'payments' => [
                    ['attributes' => ['status' => 'paid', 'amount' => 500]],
                ],
            ],
        ];

        $this->assertTrue($service->checkoutSessionIsPaid($paidSession, 500));
        $this->assertFalse($service->checkoutSessionIsPaid($paidSession, 501));
        $this->assertFalse($service->checkoutSessionIsPaid([
            'attributes' => ['status' => 'active'],
        ], 500));
    }

    private function vendorWithItem(): array
    {
        $store = Store::create([
            'name' => 'POS Test Store',
            'slug' => 'pos-test-store',
            'is_open' => true,
        ]);
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'store_id' => $store->id,
            'is_active' => true,
        ]);
        $item = MenuItem::create([
            'store_id' => $store->id,
            'name' => 'Test Snack',
            'price' => 5,
            'current_stock' => 5,
            'is_available' => true,
        ]);

        return [$vendor, $store, $item];
    }

    private function startWalletSale(string $method): array
    {
        [$vendor, $store, $item] = $this->vendorWithItem();
        $sessionId = 'cs_test_'.$method;

        $this->mock(PaymongoService::class)
            ->shouldReceive('createCheckoutSession')
            ->once()
            ->andReturn([
                'id' => $sessionId,
                'attributes' => ['checkout_url' => 'https://checkout.paymongo.test/session'],
            ]);

        $this->actingAs($vendor)
            ->withHeader('X-Inertia', 'true')
            ->post(route('vendor.pos.store'), [
            'customer_name' => 'Test Walk-in',
            'payment_method' => $method,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertStatus(409);
        $this->withHeader('X-Inertia', '');

        $order = Order::where('order_type', 'walk_in')->firstOrFail();

        return [$vendor, $store, $item, $order];
    }
}
