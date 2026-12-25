@extends('layouts.app')

@section('title', 'Checkout - '.config('app.name', 'Payment demo'))

@section('content')
    <div class="checkout-grid">
        <section class="panel checkout-panel" aria-labelledby="checkout-title">
            <p class="eyebrow">Payment details</p>
            <h1 id="checkout-title">Choose how to pay</h1>
            <p class="intro">Select a provider and enter your payment details to continue.</p>

            @if(config('multi-payment.demo_mode'))
                <div class="notice" role="status">
                    <span aria-hidden="true">ⓘ</span>
                    <span><strong>Local demo mode.</strong> All four providers are available to preview. Payments are simulated; no provider is contacted and no money moves.</span>
                </div>
            @endif

            @if(session('checkout_notice'))
                <div class="notice" role="status"><span aria-hidden="true">ⓘ</span><span>{{ session('checkout_notice') }}</span></div>
            @endif

            @if($errors->any())
                <div class="error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('payment.create') }}">
                @csrf
                @if(count($gateways))
                    <fieldset>
                        <legend>Payment provider</legend>
                        <div class="gateway-grid">
                            @foreach($gateways as $key => $label)
                                <label class="gateway-option">
                                    <input type="radio" name="gateway" value="{{ $key }}" @checked(old('gateway', $selectedGateway) === $key) required>
                                    <span class="gateway-mark" aria-hidden="true">{{ strtoupper(substr($label, 0, 2)) }}</span>
                                    <span>
                                        <span class="gateway-name">{{ $label }}</span>
                                        <span class="gateway-hint">{{ config('multi-payment.demo_mode') ? 'Local preview' : 'Secure payment' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @else
                    <div class="notice" role="status"><span aria-hidden="true">ⓘ</span><span>No provider is configured. Add sandbox credentials to your <code>.env</code> file or enable local demo mode.</span></div>
                @endif

                <div class="field-wrap">
                    <label class="field-label" for="amount">Amount</label>
                    <div class="field-row">
                        <select class="field" id="currency" name="currency" required>
                            @foreach(['INR', 'USD', 'EUR', 'GBP', 'AUD', 'CAD', 'SGD'] as $currency)
                                <option value="{{ $currency }}" @selected(old('currency', 'INR') === $currency)>{{ $currency }}</option>
                            @endforeach
                        </select>
                        <input class="field" id="amount" name="amount" type="number" min="1" max="1000000" step="0.01" value="{{ old('amount', '100.00') }}" inputmode="decimal" placeholder="0.00" required>
                    </div>
                </div>

                <div class="field-wrap">
                    <label class="field-label" for="email">Email address</label>
                    <input class="field" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="you@example.com" required>
                </div>

                <button class="primary-button" type="submit" @disabled(count($gateways) === 0)>
                    Continue to payment
                    <svg width="17" height="17" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
                <p class="form-footnote">Your payment details are handled by the selected provider.</p>
            </form>
        </section>

        <aside class="panel summary-panel" aria-label="Order summary">
            <div class="summary-top"><h2>Order summary</h2><p>Review before continuing</p></div>
            <div class="summary-body">
                <div class="summary-line"><span>Payment</span><strong>One-time</strong></div>
                <div class="summary-line"><span>Selected provider</span><strong id="summary-provider">Choose above</strong></div>
                <div class="summary-total"><span>Amount</span><strong id="summary-total">INR 100.00</strong></div>
                <div class="trust-row">
                    <svg width="17" height="17" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 2.5 16 5v4.7c0 3.6-2.4 6.2-6 7.8-3.6-1.6-6-4.2-6-7.8V5l6-2.5Z" stroke="currentColor" stroke-width="1.5"/><path d="m7.4 9.8 1.7 1.7 3.6-3.7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Payment information is sent over a secure connection to the payment provider you choose.</span>
                </div>
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
<script>
    (() => {
        const amount = document.getElementById('amount');
        const currency = document.getElementById('currency');
        const total = document.getElementById('summary-total');
        const provider = document.getElementById('summary-provider');

        const updateTotal = () => {
            const value = Number(amount.value || 0);
            try {
                total.textContent = new Intl.NumberFormat(undefined, {
                    style: 'currency', currency: currency.value, minimumFractionDigits: 2
                }).format(value);
            } catch (_) {
                total.textContent = `${currency.value} ${value.toFixed(2)}`;
            }
        };

        const updateProvider = () => {
            const selected = document.querySelector('input[name="gateway"]:checked');
            provider.textContent = selected?.closest('label')?.querySelector('.gateway-name')?.textContent.trim() || 'Choose above';
        };

        amount.addEventListener('input', updateTotal);
        currency.addEventListener('change', updateTotal);
        document.querySelectorAll('input[name="gateway"]').forEach((input) => input.addEventListener('change', updateProvider));
        updateTotal();
        updateProvider();
    })();
</script>
@endpush
