<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checkout - {{ config('app.name', 'Payment demo') }}</title>
    <style>
        body { font: 16px/1.5 system-ui, sans-serif; background: #f4f6fb; color: #172033; margin: 0; }
        main { max-width: 620px; margin: 7vh auto; padding: 32px; background: white; border-radius: 16px; box-shadow: 0 12px 40px #17203312; }
        h1 { margin-top: 0; } label, legend { font-weight: 650; }
        input[type=email], input[type=number], select { display: block; width: 100%; box-sizing: border-box; padding: 12px; margin: 7px 0 18px; border: 1px solid #ccd3df; border-radius: 8px; font: inherit; }
        fieldset { border: 0; padding: 0; margin: 0 0 18px; }
        .option { display: flex; align-items: center; gap: 10px; padding: 12px; margin-top: 8px; border: 1px solid #ccd3df; border-radius: 8px; font-weight: 500; }
        button { background: #2459d3; color: white; border: 0; padding: 13px 20px; border-radius: 8px; font: inherit; font-weight: 650; cursor: pointer; }
        .notice { padding: 12px; border-radius: 8px; background: #edf4ff; margin-bottom: 18px; }
        .error { color: #a32121; margin: 12px 0; }
    </style>
</head>
<body>
<main>
    <h1>Choose how to pay</h1>
    <p>Select a payment provider, enter your details, then continue.</p>

    @if(config('multi-payment.demo_mode'))
        <p class="notice" role="status"><strong>Local demo mode:</strong> all four options are available. Payments are simulated here; no provider is contacted and no money moves.</p>
    @endif

    @if(session('checkout_notice'))
        <p class="notice" role="status">{{ session('checkout_notice') }}</p>
    @endif

    @if($errors->any())
        <div class="error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ route('payment.create') }}">
        @csrf
        @if(count($gateways))
            <fieldset>
                <legend>Payment provider</legend>
                @foreach($gateways as $key => $label)
                    <label class="option">
                        <input type="radio" name="gateway" value="{{ $key }}" @checked(old('gateway', $selectedGateway) === $key) required>
                        {{ $label }}
                    </label>
                @endforeach
            </fieldset>
        @else
            <p class="notice">No payment provider is configured yet. Add test credentials to your .env file first.</p>
        @endif

        <label for="amount">Amount</label>
        <div style="display:flex; gap:10px; align-items:center;">
            <select id="currency" name="currency" style="width:100px; margin:7px 0 18px; padding:12px; border:1px solid #ccd3df; border-radius:8px; font:inherit;" required>
                @foreach(['INR', 'USD', 'EUR', 'GBP', 'AUD', 'CAD', 'SGD'] as $currency)
                    <option value="{{ $currency }}" @selected(old('currency', 'INR') === $currency)>{{ $currency }}</option>
                @endforeach
            </select>
            <input id="amount" name="amount" type="number" min="1" max="1000000" step="0.01" value="{{ old('amount', '100.00') }}" required>
        </div>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>

        <button type="submit" @disabled(count($gateways) === 0)>Continue to payment</button>
    </form>
</main>
</body>
</html>
