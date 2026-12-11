<?php

namespace Tests\Unit;

use App\Services\PaymongoService;
use App\Services\PaymentAvailability;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Store;
use Tests\TestCase;

class PaymentAvailabilityTest extends TestCase
{
    public function test_disabled_gateway_hides_wallets_but_preserves_cash_on_delivery(): void
    {
        $this->setGateway(true, false);
        $availability = new PaymentAvailability();

        $this->assertFalse($availability->onlinePaymentsEnabled());
        $this->assertSame(['cod'], array_keys($availability->availableTypes()));
        $this->assertTrue($availability->codAvailable());
        $this->assertFalse($availability->isAvailable('gcash'));
        $this->assertFalse($availability->isAvailable('paymaya'));
    }

    public function test_gateway_requires_explicit_enablement_and_matching_credentials(): void
    {
        $this->setGateway(true, true);
        $availability = new PaymentAvailability();
        $this->assertTrue($availability->onlinePaymentsEnabled());
        $this->assertTrue($availability->isAvailable('gcash'));
        $this->assertTrue($availability->isAvailable('paymaya'));

        $this->app->detectEnvironment(fn () => 'production');
        $this->assertFalse($availability->onlinePaymentsEnabled(), 'Test keys must not enable production checkout.');

        config()->set('services.paymongo.enabled', false);
        $this->assertFalse($availability->onlinePaymentsEnabled());

        config()->set('services.paymongo.enabled', true);
        config()->set('services.paymongo.secret_key', null);
        $this->assertFalse($availability->onlinePaymentsEnabled());

        config()->set('services.paymongo.secret_key', 'not-a-paymongo-key');
        $this->assertFalse($availability->onlinePaymentsEnabled());

        config()->set('services.paymongo.secret_key', 'sk_live_mocksecret');
        config()->set('services.paymongo.public_key', 'pk_test_mockpublic');
        $this->assertFalse($availability->onlinePaymentsEnabled());
    }

    public function test_disabled_gateway_never_sends_a_checkout_request(): void
    {
        Http::fake();
        $this->setGateway(true, false);

        $result = (new PaymongoService(new PaymentAvailability()))->createCheckoutSession(
            [['name' => 'Test item', 'amount' => 100, 'quantity' => 1, 'currency' => 'PHP']],
            'https://example.test/success',
            'https://example.test/cancel',
            'Test only',
            ['gcash'],
            false,
        );

        $this->assertNull($result);
        Http::assertNothingSent();
    }

    public function test_enabled_gateway_uses_mocked_hosted_checkout_without_external_request(): void
    {
        $this->setGateway(true, true);
        Http::fake([
            'api.paymongo.com/v1/checkout_sessions' => Http::response([
                'data' => ['id' => 'cs_test_mock', 'attributes' => ['checkout_url' => 'https://checkout.example.test/mock']],
            ], 200),
        ]);

        $result = (new PaymongoService(new PaymentAvailability()))->createCheckoutSession(
            [['name' => 'Test item', 'amount' => 100, 'quantity' => 1, 'currency' => 'PHP']],
            'https://example.test/success',
            'https://example.test/cancel',
            'Test only',
            ['gcash'],
            false,
        );

        $this->assertSame('cs_test_mock', $result['id']);
        Http::assertSent(fn (ClientRequest $request) => str_ends_with($request->url(), '/checkout_sessions'));
    }

    public function test_inertia_payment_options_use_server_side_availability(): void
    {
        $this->setGateway(true, false);
        $shared = (new \App\Http\Middleware\HandleInertiaRequests())->share(\Illuminate\Http\Request::create('/'));

        $this->assertSame(['cod'], array_column($shared['paymentTypes'], 'key'));
        $this->assertSame(['online_enabled' => false, 'cod_enabled' => true], $shared['paymentAvailability']);
    }

    public function test_vendor_pos_rejects_direct_disabled_wallet_submission_before_database_writes(): void
    {
        $this->setGateway(true, false);
        Http::fake();
        $controller = new class(new PaymongoService(new PaymentAvailability()), new PaymentAvailability()) extends \App\Http\Controllers\Vendor\PosController {
            protected function vendorStore(Request $request): Store
            {
                return new Store(['id' => 99]);
            }
        };
        $request = Request::create('/vendor/pos', 'POST', ['payment_method' => 'paymaya']);

        $response = $controller->store($request);

        $this->assertSame(302, $response->getStatusCode());
        Http::assertNothingSent();
    }

    private function setGateway(bool $enabled, bool $keys): void
    {
        config()->set('services.paymongo.enabled', $enabled);
        config()->set('services.paymongo.public_key', $keys ? 'pk_test_mockpublic' : null);
        config()->set('services.paymongo.secret_key', $keys ? 'sk_test_mocksecret' : null);
        config()->set('payments.types', [
            'cod' => ['key' => 'cod', 'requires_account_number' => false],
            'gcash' => ['key' => 'gcash', 'requires_account_number' => true],
            'paymaya' => ['key' => 'paymaya', 'requires_account_number' => true],
        ]);
    }
}
