@extends('layouts.app')

@section('title', 'Payment status - '.config('app.name', 'Payment demo'))

@section('content')
    @php($captured = $transaction->status === 'captured')
    @php($demo = ($transaction->metadata['demo_mode'] ?? false) === true)

    <section class="panel result-panel">
        <div class="result-icon {{ $captured ? 'success' : '' }}" aria-hidden="true">
            @if($captured)
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="m5 12.5 4.5 4.5L19 7.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            @else
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            @endif
        </div>

        <p class="eyebrow">Transaction update</p>
        <h1>{{ $captured ? 'Payment received' : 'Payment status' }}</h1>
        <span class="result-status {{ $transaction->status }}">{{ $transaction->status }}</span>

        @if($demo)
            <p class="result-copy">This is a local demo transaction. No payment provider was contacted and no real payment was made.</p>
        @elseif($captured)
            <p class="result-copy">The payment provider confirmed this transaction.</p>
        @else
            <p class="result-copy">The transaction is not confirmed yet. Check the provider dashboard before retrying.</p>
        @endif

        <dl class="result-details">
            <div><dt>Provider</dt><dd>{{ ucfirst($transaction->gateway) }}</dd></div>
            <div><dt>Amount</dt><dd>{{ $transaction->currency }} {{ number_format((float) $transaction->amount, 2) }}</dd></div>
            <div><dt>Order reference</dt><dd>{{ $transaction->receipt_id }}</dd></div>
        </dl>

        <a class="back-link" href="{{ route('payment.checkout') }}">← Return to checkout</a>
    </section>
@endsection
