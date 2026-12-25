<meta name="csrf-token" content="{{ csrf_token() }}">
<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
<p id="payment-message">Continue in Cashfree's secure payment window.</p>
<button id="cashfree-pay-button" type="button">Pay with Cashfree</button>

<script>
    const cashfree = Cashfree({
        mode: @json(config('multi-payment.gateways.cashfree.test_mode') ? 'sandbox' : 'production')
    });
    const checkoutOptions = {
        paymentSessionId: @json($response['raw']['payment_session_id'] ?? ''),
        redirectTarget: '_modal'
    };

    document.getElementById('cashfree-pay-button').addEventListener('click', async () => {
        const button = document.getElementById('cashfree-pay-button');
        const message = document.getElementById('payment-message');
        button.disabled = true;
        try {
            const result = await cashfree.checkout(checkoutOptions);
            if (result?.error) {
                throw new Error(result.error.message || 'Payment was not completed.');
            }

            const response = await fetch(@json($verifyUrl), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ order_id: @json($response['raw']['order_id'] ?? '') })
            });
            const verified = await response.json();
            if (!response.ok || !verified.ok) {
                throw new Error(verified.message || 'The provider has not confirmed the payment yet.');
            }

            window.location.assign(verified.redirect);
        } catch (error) {
            message.textContent = error.message || 'Payment could not be confirmed. You can retry or check Cashfree.';
            button.disabled = false;
        }
    });
</script>
