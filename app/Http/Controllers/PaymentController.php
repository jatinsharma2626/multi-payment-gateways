<?php

namespace App\Http\Controllers;

use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use VendorName\MultiPayment\Exceptions\PaymentGatewayException;
use VendorName\MultiPayment\Models\PaymentTransaction;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentGatewayService $payments)
    {
    }

    public function checkout(Request $request)
    {
        if ($request->filled('session_id')) {
            try {
                $transaction = $this->payments->verifyStripeCheckout((string) $request->query('session_id'));

                return redirect()->route('payment.result', ['receipt' => $transaction->receipt_id]);
            } catch (\Throwable $exception) {
                Log::warning('Stripe checkout return could not be verified.');

                return redirect()->route('payment.checkout')
                    ->with('checkout_notice', 'Stripe has not confirmed this payment. Check your payment status before trying again.');
            }
        }

        $gateways = $this->payments->availableGateways();

        return view('checkout', [
            'gateways' => $gateways,
            'selectedGateway' => $request->query('gateway', array_key_first($gateways)),
        ]);
    }

    public function createPayment(Request $request)
    {
        $data = $request->validate([
            'gateway' => ['required', 'string', Rule::in(array_keys($this->payments->availableGateways()))],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000', 'decimal:0,2'],
            'currency' => ['required', 'string', Rule::in(['INR', 'USD', 'EUR', 'GBP', 'AUD', 'CAD', 'SGD'])],
            'email' => ['required', 'email', 'max:255'],
        ]);

        try {
            $result = $this->payments->create(
                $data['gateway'],
                (float) $data['amount'],
                $data['currency'],
                $data['email'],
            );

            if ($result['demo'] ?? false) {
                return redirect()->route('payment.result', ['receipt' => $result['transaction']->receipt_id]);
            }

            return view('payment.redirect', [
                'gateway' => $data['gateway'],
                'response' => $result['response'],
                'receipt' => $result['transaction']->receipt_id,
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Could not create payment.', ['gateway' => $data['gateway']]);

            return redirect()->route('payment.checkout', ['gateway' => $data['gateway']])
                ->withInput()
                ->with('checkout_notice', 'The payment could not be started. Check the provider credentials and try again.');
        }
    }

    public function verifyPayment(Request $request, string $gateway): RedirectResponse|JsonResponse
    {
        abort_unless(in_array($gateway, ['razorpay', 'payu', 'cashfree'], true), 404);

        try {
            $transaction = $this->payments->verifyReturn($gateway, $request->all());

            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'redirect' => route('payment.result', ['receipt' => $transaction->receipt_id])]);
            }

            return redirect()->route('payment.result', ['receipt' => $transaction->receipt_id]);
        } catch (\Throwable $exception) {
            Log::notice('Payment return was not verified.', ['gateway' => $gateway]);

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Payment has not been confirmed.'], 422);
            }

            return redirect()->route('payment.checkout')
                ->with('checkout_notice', 'The provider did not confirm this payment. Check its status before retrying.');
        }
    }

    public function paymentReturn(Request $request, string $gateway): RedirectResponse
    {
        if ($gateway !== 'payu') {
            abort(404);
        }

        try {
            $transaction = $this->payments->verifyReturn($gateway, $request->all());

            return redirect()->route('payment.result', ['receipt' => $transaction->receipt_id]);
        } catch (\Throwable $exception) {
            Log::notice('PayU return was not verified.');

            return redirect()->route('payment.checkout')
                ->with('checkout_notice', 'PayU did not confirm this payment. Check its status before retrying.');
        }
    }

    public function result(string $receipt)
    {
        $transaction = PaymentTransaction::query()->where('receipt_id', $receipt)->firstOrFail();

        return view('payment.result', compact('transaction'));
    }

    public function webhook(Request $request, string $gateway): JsonResponse
    {
        abort_unless(in_array($gateway, ['razorpay', 'stripe', 'payu', 'cashfree'], true), 404);

        try {
            $result = $this->payments->handleWebhook(
                $gateway,
                $request->getContent(),
                (string) ($request->header('x-razorpay-signature')
                    ?? $request->header('stripe-signature')
                    ?? $request->header('x-webhook-signature')),
                $request->header('x-webhook-timestamp'),
            );

            return response()->json(['ok' => true, 'result' => $result]);
        } catch (\Throwable $exception) {
            Log::warning('Payment webhook rejected.', ['gateway' => $gateway]);

            return response()->json(['ok' => false, 'message' => 'Webhook verification failed.'], 400);
        }
    }
}
