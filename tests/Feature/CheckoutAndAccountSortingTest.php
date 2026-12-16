<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\User;
use App\Services\PaymongoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckoutAndAccountSortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_accounts_are_sorted_by_login_activity_with_never_logged_in_last(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $neverLoggedIn = User::factory()->create(['name' => 'A Never Logged In']);
        $older = User::factory()->create(['name' => 'B Older Login']);
        $newer = User::factory()->create(['name' => 'Z Newer Login']);
        $older->forceFill(['last_login_at' => now()->subDay()])->save();
        $newer->forceFill(['last_login_at' => now()])->save();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.data.0.id', $newer->id)
                ->where('users.data.1.id', $older->id)
                ->where('users.data.2.id', $neverLoggedIn->id)
                ->where('users.data.3.id', $admin->id)
            );
    }

    public function test_customer_can_submit_cart_items_directly_to_existing_checkout_handler(): void
    {
        $customer = User::factory()->create();
        $store = Store::create([
            'name' => 'Checkout Test Store',
            'slug' => 'checkout-test-store',
            'is_open' => true,
        ]);
        $item = MenuItem::create([
            'store_id' => $store->id,
            'name' => 'Checkout Test Snack',
            'price' => 25,
            'current_stock' => 4,
            'is_available' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('orders.store'), [
                'checkout_token' => '4dc68827-cb0c-411d-91af-d0acd5fec208',
                'items' => [['menu_item_id' => $item->id, 'quantity' => 2]],
                'payment_method' => 'cod',
                'delivery_address' => 'Campus Gate',
                'contact_phone' => '09170000000',
            ])
            ->assertRedirect(route('orders.index'));

        $order = Order::with('orderItems')->firstOrFail();
        $this->assertSame($customer->id, $order->user_id);
        $this->assertSame(50.0, (float) $order->total_amount);
        $this->assertSame(2, $order->orderItems->first()->quantity);
        $this->assertSame(2, $item->fresh()->current_stock);

        $this->actingAs($customer)
            ->post(route('orders.store'), [
                'checkout_token' => '4dc68827-cb0c-411d-91af-d0acd5fec208',
                'items' => [['menu_item_id' => $item->id, 'quantity' => 2]],
                'payment_method' => 'cod',
                'delivery_address' => 'Campus Gate',
                'contact_phone' => '09170000000',
            ])
            ->assertRedirect(route('orders.index'));

        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_wallet_checkout_redirects_to_paymongo_without_account_number(): void
    {
        config()->set('services.paymongo.enabled', true);
        config()->set('services.paymongo.public_key', 'pk_test_mockpublic');
        config()->set('services.paymongo.secret_key', 'sk_test_mocksecret');

        $checkoutUrl = 'https://checkout.paymongo.test/session';
        $this->mock(PaymongoService::class)
            ->shouldReceive('createCheckoutSession')
            ->twice()
            ->withArgs(fn (...$args) => in_array($args[4] ?? [], [['gcash'], ['paymaya']], true))
            ->andReturn([
                'id' => 'cs_test_hosted_checkout',
                'attributes' => ['checkout_url' => $checkoutUrl],
            ]);

        $customer = User::factory()->create();
        $store = Store::create([
            'name' => 'Hosted Checkout Test Store',
            'slug' => 'hosted-checkout-test-store',
            'is_open' => true,
        ]);
        $item = MenuItem::create([
            'store_id' => $store->id,
            'name' => 'Hosted Checkout Test Snack',
            'price' => 25,
            'current_stock' => 4,
            'is_available' => true,
        ]);

        foreach (['gcash', 'paymaya'] as $index => $method) {
            $response = $this->actingAs($customer)
                ->withHeader('X-Inertia', 'true')
                ->post(route('orders.store'), [
                    'checkout_token' => $index === 0
                        ? '4dc68827-cb0c-411d-91af-d0acd5fec208'
                        : 'e4e6f4f4-bf6b-47b6-adf3-d5eb9298da8e',
                    'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
                    'payment_method' => $method,
                    'delivery_address' => 'Campus Gate',
                    'contact_phone' => '09170000000',
                ]);

            $response->assertStatus(409)
                ->assertHeader('X-Inertia-Location', $checkoutUrl);

            $this->assertDatabaseHas('payments', [
                'method' => $method,
                'account_number' => null,
                'checkout_session_id' => 'cs_test_hosted_checkout',
            ]);
        }

        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseCount('orders', 2);
        $this->assertSame(2, $item->fresh()->current_stock);
    }
}
