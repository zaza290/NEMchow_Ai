<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymongoService
{
    protected ?string $secretKey;
    protected string $baseUrl = 'https://api.paymongo.com/v1';
    private ?PaymentAvailability $availability;

    public function __construct(?PaymentAvailability $availability = null)
    {
        $this->secretKey = config('services.paymongo.secret_key');
        $this->availability = $availability;
    }

    /**
     * Create a Checkout Session
     *
     * @param array $items Array of items with name, amount, quantity, currency
     * @param string $successUrl
     * @param string $cancelUrl
     * @param string $description
     * @return array|null
     */
    public function createCheckoutSession(
        array $lineItems,
        string $successUrl,
        string $cancelUrl,
        string $description = 'Payment for Order',
        array $paymentMethodTypes = ['gcash', 'paymaya', 'card'],
        bool $sendEmailReceipt = true
    ): ?array {
        if (!($this->availability ?? app(PaymentAvailability::class))->onlinePaymentsEnabled()) {
            return null;
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout((int) config('services.paymongo.timeout', 15))
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Authorization' => 'Basic ' . base64_encode($this->secretKey . ':'),
                ])->post($this->baseUrl . '/checkout_sessions', [
                'data' => [
                    'attributes' => [
                        'send_email_receipt' => $sendEmailReceipt,
                        'show_description' => true,
                        'show_line_items' => true,
                        'description' => $description,
                        'line_items' => $lineItems,
                        'payment_method_types' => $paymentMethodTypes,
                        'success_url' => $successUrl,
                        'cancel_url' => $cancelUrl,
                    ],
                ],
            ]);

            if ($response->successful()) {
                return $response->json('data');
            }

            Log::error('Paymongo Checkout Session Error: ' . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error('Paymongo Checkout Session Exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Retrieve a Checkout Session
     *
     * @param string $sessionId
     * @return array|null
     */
    public function retrieveCheckoutSession(string $sessionId): ?array
    {
        try {
            $response = Http::connectTimeout(3)
                ->timeout((int) config('services.paymongo.timeout', 15))
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Authorization' => 'Basic ' . base64_encode($this->secretKey . ':'),
                ])->get($this->baseUrl . '/checkout_sessions/' . $sessionId);

            if ($response->successful()) {
                return $response->json('data');
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Paymongo Retrieve Session Exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Confirm a hosted checkout using PayMongo's server-side session response.
     * A browser redirect alone is not proof of payment.
     */
    public function checkoutSessionIsPaid(?array $session, int $expectedAmount): bool
    {
        if ($session === null) {
            return false;
        }

        $attributes = $session['attributes'] ?? [];
        $sessionPaid = in_array(
            strtolower((string) ($attributes['status'] ?? '')),
            ['paid', 'succeeded'],
            true
        );
        $payments = $attributes['payments'] ?? [];

        if (isset($payments['data']) && is_array($payments['data'])) {
            $payments = $payments['data'];
        }

        if (is_array($payments)) {
            foreach ($payments as $payment) {
                $paymentAttributes = $payment['attributes'] ?? [];
                $status = strtolower((string) ($paymentAttributes['status'] ?? ''));
                $amount = $paymentAttributes['amount'] ?? null;

                if (in_array($status, ['paid', 'succeeded'], true) && (int) $amount === $expectedAmount) {
                    return true;
                }
            }
        }

        $intent = $attributes['payment_intent'] ?? [];
        $intentAttributes = $intent['attributes'] ?? [];
        $intentStatus = strtolower((string) ($intentAttributes['status'] ?? $intent['status'] ?? ''));
        $intentAmount = $intentAttributes['amount'] ?? $intent['amount'] ?? null;

        return $sessionPaid
            && is_numeric($intentAmount)
            && (int) $intentAmount === $expectedAmount
            && ($intentStatus === '' || in_array($intentStatus, ['paid', 'succeeded'], true));
    }

    /**
     * Return a provider payment ID suitable for the receipt reference field.
     */
    public function checkoutPaymentReference(array $session): ?string
    {
        $attributes = $session['attributes'] ?? [];
        $payments = $attributes['payments'] ?? [];

        if (isset($payments['data'][0]['id'])) {
            return (string) $payments['data'][0]['id'];
        }
        if (isset($payments[0]['id'])) {
            return (string) $payments[0]['id'];
        }

        return isset($attributes['payment_intent']['id'])
            ? (string) $attributes['payment_intent']['id']
            : null;
    }
}
