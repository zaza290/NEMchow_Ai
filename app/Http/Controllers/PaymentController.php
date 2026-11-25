<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\PaymongoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(private PaymongoService $paymongoService)
    {
    }

    /**
     * Verify the provider's checkout session before recording payment success.
     */
    public function transactionSuccess(Request $request, Transaction $transaction)
    {
        abort_unless((int) $transaction->user_id === (int) $request->user()->id, 404);

        if ($transaction->payment_status === 'paid') {
            return redirect()->route('orders.index')
                ->with('success', 'Payment successful! Your orders are now being prepared.');
        }

        $transaction->load('orders.payment');
        $payment = $transaction->orders->first()?->payment;
        $sessionId = $payment?->checkout_session_id;
        $session = $sessionId
            ? $this->paymongoService->retrieveCheckoutSession($sessionId)
            : null;
        $expectedAmount = (int) round((float) $transaction->total_amount * 100);

        if (
            ! $session
            || ($session['id'] ?? null) !== $sessionId
            || ! $this->paymongoService->checkoutSessionIsPaid($session, $expectedAmount)
        ) {
            Log::warning('PayMongo returned without a verified customer payment', [
                'transaction_id' => $transaction->id,
                'checkout_session_id' => $sessionId,
            ]);

            return redirect()->route('orders.index')
                ->with('error', 'Payment has not been confirmed. Please check your orders before trying again.');
        }

        $referenceNumber = $this->paymongoService->checkoutPaymentReference($session);
        if ($referenceNumber) {
            foreach ($transaction->orders as $order) {
                $order->payment()->update(['reference_number' => $referenceNumber]);
            }
        }

        $transaction->markAsPaid();

        return redirect()->route('orders.index')
            ->with('success', 'Payment successful! Your orders are now being prepared.');
    }

    /**
     * Handle cancelled payment for a transaction.
     */
    public function transactionCancel(Request $request, Transaction $transaction)
    {
        abort_unless((int) $transaction->user_id === (int) $request->user()->id, 404);

        if ($transaction->payment_status === 'paid') {
            return redirect()->route('orders.index')
                ->with('success', 'Payment was already confirmed.');
        }

        // Reflect the cancelled checkout in both dashboards.
        foreach ($transaction->orders as $order) {
            $order->markPaymentAsFailed();
        }
        $transaction->update(['payment_status' => 'failed']);

        return redirect()->route('orders.index')
            ->with('error', 'Payment was cancelled. You can try paying again from your orders list.');
    }
}
