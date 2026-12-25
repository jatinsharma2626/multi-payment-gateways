@extends('layouts.app')

@section('title', 'Continue with '.ucfirst($gateway))

@section('content')
    <section class="panel redirect-panel">
        <p class="eyebrow">Secure provider checkout</p>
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
    </section>
@endsection
