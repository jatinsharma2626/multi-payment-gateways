<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use VendorName\MultiPayment\Events\PaymentFailed;
use VendorName\MultiPayment\Events\PaymentSuccess;
use VendorName\MultiPayment\Exceptions\PaymentGatewayException;
use VendorName\MultiPayment\Facades\MultiPayment;
use VendorName\MultiPayment\Models\PaymentTransaction;

class PaymentGatewayService
{
    private const GATEWAYS = [
        'razorpay' => 'Razorpay',
        'stripe' => 'Stripe',
        'payu' => 'PayU',
        'cashfree' => 'Cashfree',
    ];

    public function availableGateways(): array
    {
        if (config('multi-payment.demo_mode')) {
            return self::GATEWAYS;
        }

        $requiredConfig = [
            'razorpay' => ['multi-payment.gateways.razorpay.key_id', 'multi-payment.gateways.razorpay.key_secret'],
            'stripe' => ['multi-payment.gateways.stripe.secret_key'],
            'payu' => ['multi-payment.gateways.payu.merchant_key', 'multi-payment.gateways.payu.salt'],
            'cashfree' => ['multi-payment.gateways.cashfree.app_id', 'multi-payment.gateways.cashfree.secret_key'],
        ];

        return array_filter(self::GATEWAYS, function (string $gateway) use ($requiredConfig): bool {
            foreach ($requiredConfig[$gateway] as $key) {
                if (blank(config($key))) {
                    return false;
                }
            }

            return true;
        }, ARRAY_FILTER_USE_KEY);
    }

    public function create(string $gateway, float $amount, string $currency, string $email): array
    {
        abort_unless(array_key_exists($gateway, $this->availableGateways()), 422, 'This payment gateway is not configured.');

        $receiptId = (string) Str::uuid();
        $transaction = PaymentTransaction::create([
            'gateway' => $gateway,
            'receipt_id' => $receiptId,
            'amount' => $amount,
            'currency' => $currency,
            'customer_email' => $email,
            'status' => 'pending',
            'metadata' => [],
        ]);

        if (config('multi-payment.demo_mode')) {
            $response = [
                'success' => true,
                'gateway' => $gateway,
                'transaction_id' => 'demo_'.Str::uuid(),
                'status' => 'captured',
                'message' => 'Local demo payment simulated. No provider was contacted.',
                'raw' => ['demo_mode' => true],
            ];

            $transaction->update([
                'transaction_id' => $response['transaction_id'],
                'status' => 'captured',
                'metadata' => ['demo_mode' => true],
                'raw_response' => $response['raw'],
            ]);

            return ['transaction' => $transaction->fresh(), 'response' => $response, 'demo' => true];
        }

        try {
            // The package exposes gateway selection through its driver manager.
            $response = MultiPayment::driver($gateway)->charge([
                'amount' => $amount,
                'currency' => $currency,
                'email' => $email,
                'receipt_id' => $receiptId,
                'description' => 'Order '.$receiptId,
            ]);

            if ($gateway === 'payu') {
                $response['raw']['surl'] = route('payment.return', ['gateway' => 'payu']);
                $response['raw']['furl'] = route('payment.return', ['gateway' => 'payu']);
            }

            $responseReady = match ($gateway) {
                'razorpay' => !empty($response['transaction_id']) && isset($response['raw']['amount'], $response['raw']['currency']),
                'stripe' => !empty($response['raw']['url']),
                'payu' => !empty($response['raw']['url']) && !empty($response['raw']['hash']),
                'cashfree' => !empty($response['raw']['order_id']) && !empty($response['raw']['payment_session_id']),
            };
            if (!$responseReady) {
                throw new PaymentGatewayException('The provider returned an incomplete checkout response.', $gateway);
            }

            $transaction->update([
                'transaction_id' => $response['transaction_id'] ?? null,
                'status' => $response['status'] ?? 'pending',
                'raw_response' => $response['raw'] ?? [],
            ]);

            return ['transaction' => $transaction->fresh(), 'response' => $response];
        } catch (\Throwable $exception) {
            $transaction->update([
                'status' => 'failed',
                'raw_response' => ['error' => $exception->getMessage()],
            ]);
            event(new PaymentFailed($exception instanceof \Exception
                ? $exception
                : new \RuntimeException($exception->getMessage(), previous: $exception), $gateway));

            throw $exception;
        }
    }

    public function verifyReturn(string $gateway, array $payload): PaymentTransaction
    {
        $transaction = match ($gateway) {
            'razorpay' => PaymentTransaction::query()
                ->where('gateway', $gateway)
                ->where('transaction_id', $payload['razorpay_order_id'] ?? '')
                ->firstOrFail(),
            'payu' => PaymentTransaction::query()
                ->where('gateway', $gateway)
                ->where('receipt_id', $payload['txnid'] ?? '')
                ->firstOrFail(),
            'cashfree' => PaymentTransaction::query()
                ->where('gateway', $gateway)
                ->where('transaction_id', $payload['order_id'] ?? '')
                ->firstOrFail(),
            default => throw new PaymentGatewayException('This gateway does not use this return flow.', $gateway),
        };

        if ($transaction->status === 'captured') {
            return $transaction;
        }

        if ($gateway === 'payu'
            && (int) round((float) ($payload['amount'] ?? 0) * 100) !== (int) round((float) $transaction->amount * 100)) {
            throw new PaymentGatewayException('The returned amount does not match the order.', $gateway);
        }

        $response = MultiPayment::driver($gateway)->verify($payload);

        if (!($response['success'] ?? false) || !in_array(strtolower((string) ($response['status'] ?? '')), ['captured', 'paid'], true)) {
            throw new PaymentGatewayException('The provider has not confirmed this payment.', $gateway);
        }

        if ($gateway === 'cashfree') {
            $providerAmount = $response['raw']['order_amount'] ?? null;
            $providerCurrency = $response['raw']['order_currency'] ?? null;
            if ($providerAmount === null
                || (int) round((float) $providerAmount * 100) !== (int) round((float) $transaction->amount * 100)
                || strtoupper((string) $providerCurrency) !== strtoupper($transaction->currency)) {
                throw new PaymentGatewayException('Cashfree order details do not match this payment.', $gateway);
            }
        }

        $metadata = $transaction->metadata ?? [];
        if ($gateway === 'razorpay') {
            $metadata['razorpay_payment_id'] = $response['transaction_id'] ?? null;
        }

        $transaction->update([
            'transaction_id' => $gateway === 'razorpay'
                ? $transaction->transaction_id
                : ($response['transaction_id'] ?? $transaction->transaction_id),
            'status' => 'captured',
            'raw_response' => $response['raw'] ?? $payload,
            'metadata' => $metadata,
        ]);

        event(new PaymentSuccess($response));

        return $transaction->fresh();
    }

    public function verifyStripeCheckout(string $sessionId): PaymentTransaction
    {
        $transaction = PaymentTransaction::query()
            ->where('gateway', 'stripe')
            ->where('transaction_id', $sessionId)
            ->firstOrFail();

        if ($transaction->status === 'captured') {
            return $transaction;
        }

        $session = Http::withToken(config('multi-payment.gateways.stripe.secret_key'))
            ->timeout(15)
            ->get('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($sessionId));

        if ($session->failed()
            || $session->json('status') !== 'complete'
            || $session->json('payment_status') !== 'paid'
            || $session->json('client_reference_id') !== $transaction->receipt_id
            || strtolower((string) $session->json('currency')) !== strtolower($transaction->currency)
            || (int) $session->json('amount_total') !== (int) round((float) $transaction->amount * 100)) {
            throw new PaymentGatewayException('Stripe has not confirmed this checkout session.', 'stripe');
        }

        $paymentIntent = $session->json('payment_intent');
        if (!is_string($paymentIntent) || $paymentIntent === '') {
            throw new PaymentGatewayException('Stripe did not return a payment intent.', 'stripe');
        }

        // The installed package verifies the PaymentIntent; Stripe Checkout session lookup
        // is needed because this package's verify method only accepts a PaymentIntent ID.
        $response = MultiPayment::driver('stripe')->verify(['payment_intent' => $paymentIntent]);
        if (!($response['success'] ?? false) || ($response['status'] ?? '') !== 'succeeded') {
            throw new PaymentGatewayException('Stripe payment verification failed.', 'stripe');
        }

        $transaction->update([
            'status' => 'captured',
            'raw_response' => $response['raw'] ?? [],
            'metadata' => array_merge($transaction->metadata ?? [], ['stripe_session_id' => $sessionId]),
        ]);

        event(new PaymentSuccess($response));

        return $transaction->fresh();
    }

    public function handleWebhook(string $gateway, string $rawBody, string $signature, ?string $timestamp = null): array
    {
        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            throw new PaymentGatewayException('Webhook body must be valid JSON.', $gateway);
        }

        if ($gateway === 'stripe') {
            $this->verifyStripeWebhookSignature($rawBody, $signature);
            $sessionId = $payload['data']['object']['id'] ?? null;
            if (($payload['type'] ?? null) === 'checkout.session.completed' && is_string($sessionId)) {
                $this->verifyStripeCheckout($sessionId);
            }

            return ['success' => true, 'gateway' => 'stripe', 'message' => 'Webhook verified.'];
        }

        if ($gateway === 'cashfree') {
            $webhookPayload = $payload;
            $webhookPayload['timestamp'] = $timestamp ?? '';
            $webhookPayload['rawBody'] = $rawBody;
            $verified = MultiPayment::driver('cashfree')->handleWebhook($webhookPayload, $signature);
            $orderId = $payload['data']['order']['order_id'] ?? null;
            if (is_string($orderId)) {
                $this->verifyReturn('cashfree', ['order_id' => $orderId]);
            }

            return $verified;
        }

        if ($gateway === 'razorpay') {
            if (blank(config('multi-payment.gateways.razorpay.webhook_secret'))) {
                throw new PaymentGatewayException('Razorpay webhook secret is not configured.', 'razorpay');
            }
        }

        $verified = MultiPayment::driver($gateway)->handleWebhook($payload, $signature);

        if ($gateway === 'razorpay') {

            $event = $payload['event'] ?? '';
            $orderId = $payload['payload']['payment']['entity']['order_id'] ?? null;
            if (in_array($event, ['payment.captured', 'order.paid'], true) && is_string($orderId)) {
                $transaction = PaymentTransaction::query()
                    ->where('gateway', 'razorpay')
                    ->where('transaction_id', $orderId)
                    ->first();
                if ($transaction && $transaction->status !== 'captured') {
                    $transaction->update(['status' => 'captured', 'raw_response' => $payload]);
                    event(new PaymentSuccess([
                        'success' => true,
                        'gateway' => 'razorpay',
                        'transaction_id' => $transaction->transaction_id,
                        'status' => 'captured',
                        'raw' => $payload,
                    ]));
                }
            }
        }

        if ($gateway === 'payu') {
            $this->verifyReturn('payu', $payload);
        }

        return $verified;
    }

    private function verifyStripeWebhookSignature(string $payload, string $header): void
    {
        $parts = [];
        foreach (explode(',', $header) as $pair) {
            [$key, $value] = array_pad(explode('=', trim($pair), 2), 2, null);
            if ($key !== null && $value !== null) {
                $parts[$key][] = $value;
            }
        }

        $timestamp = $parts['t'][0] ?? null;
        $signatures = $parts['v1'] ?? [];
        $secret = (string) config('multi-payment.gateways.stripe.webhook_secret');

        if (!$timestamp || !$secret || abs(time() - (int) $timestamp) > 300) {
            throw new PaymentGatewayException('Invalid or expired Stripe webhook signature.', 'stripe');
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
        foreach ($signatures as $candidate) {
            if (hash_equals($expected, $candidate)) {
                return;
            }
        }

        throw new PaymentGatewayException('Stripe webhook signature verification failed.', 'stripe');
    }
}
