<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Continue payment</title>
</head>
<body>
    <h1>Continue with {{ ucfirst($gateway) }}</h1>
    @if($gateway === 'razorpay')
        @include('vendor.multi-payment.components.razorpay', [
            'response' => $response,
            'verifyUrl' => route('payment.verify', ['gateway' => $gateway]),
        ])
    @elseif($gateway === 'stripe')
        @include('vendor.multi-payment.components.stripe', ['response' => $response])
    @elseif($gateway === 'payu')
        @include('vendor.multi-payment.components.payu', ['response' => $response])
    @elseif($gateway === 'cashfree')
        @include('vendor.multi-payment.components.cashfree', [
            'response' => $response,
            'verifyUrl' => route('payment.verify', ['gateway' => 'cashfree']),
        ])
    @endif
</body>
</html>
