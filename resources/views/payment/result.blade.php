<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment status</title>
    <style>
        body { font: 16px/1.5 system-ui, sans-serif; background: #f4f6fb; color: #172033; margin: 0; }
        main { max-width: 560px; margin: 8vh auto; padding: 32px; background: white; border-radius: 16px; box-shadow: 0 12px 40px #17203312; }
        .status { font-weight: 700; text-transform: capitalize; }
        a { display: inline-block; margin-top: 16px; padding: 12px 18px; border-radius: 8px; color: white; background: #2459d3; text-decoration: none; }
    </style>
</head>
<body>
<main>
    <h1>Payment status</h1>
    <p class="status">{{ $transaction->status }}</p>
    @if(($transaction->metadata['demo_mode'] ?? false) === true)
        <p class="status">Demo only: this payment was simulated locally. No real payment was made.</p>
    @endif
    <p>Provider: {{ ucfirst($transaction->gateway) }}</p>
    <p>Amount: {{ $transaction->currency }} {{ number_format((float) $transaction->amount, 2) }}</p>
    <p>Order reference: {{ $transaction->receipt_id }}</p>
    <a href="{{ route('payment.checkout') }}">Return to checkout</a>
</main>
</body>
</html>
