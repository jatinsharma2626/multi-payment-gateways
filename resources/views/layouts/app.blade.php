<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fb">
    <title>@yield('title', config('app.name', 'Checkout'))</title>
    <style>
        :root { color-scheme: light; --ink:#182338; --muted:#718096; --line:#e3e8f0; --paper:#fff; --canvas:#f5f7fb; --blue:#3157d5; --blue-dark:#2443b2; --green:#087e61; --red:#a7333b; font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
        * { box-sizing:border-box; }
        body { margin:0; background:var(--canvas); color:var(--ink); font-size:15px; line-height:1.55; }
        a { color:inherit; }
        .site-header { height:76px; border-bottom:1px solid #e9edf3; background:rgba(255,255,255,.86); }
        .header-inner,.page-shell,.site-footer { width:min(1080px,calc(100% - 40px)); margin:0 auto; }
        .header-inner { height:100%; display:flex; align-items:center; justify-content:space-between; }
        .brand { display:inline-flex; align-items:center; gap:11px; text-decoration:none; font-size:17px; font-weight:750; letter-spacing:-.35px; }
        .brand-mark { width:36px; height:36px; display:grid; place-items:center; border-radius:11px; color:white; background:linear-gradient(145deg,#5578ef,#2948c4); box-shadow:0 5px 12px #3157d533; }
        .secure-label { display:inline-flex; align-items:center; gap:7px; color:#617087; font-size:13px; font-weight:600; }
        .secure-label svg { color:var(--green); }
        .page-shell { min-height:calc(100vh - 140px); padding:48px 0 64px; }
        .site-footer { display:flex; align-items:center; justify-content:space-between; padding:18px 0 24px; color:#8792a4; font-size:12px; }
        .checkout-grid { display:grid; grid-template-columns:minmax(0,1.45fr) minmax(280px,.8fr); gap:24px; align-items:start; }
        .panel { background:var(--paper); border:1px solid var(--line); border-radius:18px; box-shadow:0 12px 32px #1d2e4a0a; }
        .checkout-panel { padding:34px; }
        .eyebrow { margin:0 0 9px; color:var(--blue); font-size:11px; font-weight:800; letter-spacing:1.3px; text-transform:uppercase; }
        h1,h2,p { margin-top:0; }
        h1 { margin-bottom:8px; font-size:clamp(27px,4vw,35px); line-height:1.15; letter-spacing:-1.2px; }
        .intro { margin-bottom:27px; color:var(--muted); }
        .field-label,legend { display:block; margin-bottom:8px; color:#344158; font-size:13px; font-weight:700; }
        .field { width:100%; height:48px; padding:0 13px; border:1px solid #d9e0ea; border-radius:9px; background:#fff; color:var(--ink); font:inherit; outline:none; transition:border-color .15s,box-shadow .15s; }
        .field:focus { border-color:#7189e8; box-shadow:0 0 0 3px #3157d51b; }
        .field-row { display:grid; grid-template-columns:116px 1fr; gap:10px; }
        .field-wrap { margin-bottom:20px; }
        fieldset { min-width:0; margin:0 0 23px; padding:0; border:0; }
        .gateway-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
        .gateway-option { position:relative; display:flex; align-items:center; gap:11px; min-height:70px; padding:12px; border:1px solid #dfe5ee; border-radius:11px; cursor:pointer; transition:border-color .15s,background .15s,box-shadow .15s; }
        .gateway-option:hover { border-color:#aab8e9; background:#fbfcff; }
        .gateway-option:has(input:checked) { border-color:var(--blue); background:#f6f8ff; box-shadow:0 0 0 2px #3157d512; }
        .gateway-option input { width:16px; height:16px; margin:0; accent-color:var(--blue); }
        .gateway-mark { width:36px; height:36px; flex:0 0 36px; display:grid; place-items:center; border-radius:9px; background:#edf1fb; color:#344fbd; font-size:12px; font-weight:800; }
        .gateway-name { display:block; font-size:13px; font-weight:750; }
        .gateway-hint { display:block; margin-top:1px; color:var(--muted); font-size:11px; }
        .notice { display:flex; gap:11px; margin:0 0 22px; padding:13px 14px; border:1px solid #eadba9; border-radius:11px; background:#fffaf0; color:#765a15; font-size:13px; }
        .notice strong { color:#5f470e; }
        .error { margin:0 0 20px; padding:12px 14px; border:1px solid #f1c4c5; border-radius:10px; background:#fff5f5; color:var(--red); font-size:13px; }
        .primary-button { width:100%; min-height:50px; display:flex; align-items:center; justify-content:center; gap:9px; border:0; border-radius:10px; background:var(--blue); color:white; font:inherit; font-weight:750; cursor:pointer; box-shadow:0 7px 14px #3157d52b; transition:background .15s,transform .15s; }
        .primary-button:hover:not(:disabled) { background:var(--blue-dark); transform:translateY(-1px); }
        .primary-button:disabled { cursor:not-allowed; opacity:.55; box-shadow:none; }
        .form-footnote { margin:12px 0 0; color:#8590a2; text-align:center; font-size:11px; }
        .summary-panel { overflow:hidden; }
        .summary-top { padding:24px; border-bottom:1px solid var(--line); }
        .summary-top h2 { margin-bottom:5px; font-size:16px; letter-spacing:-.2px; }
        .summary-top p { margin-bottom:0; color:var(--muted); font-size:12px; }
        .summary-body { padding:22px 24px 24px; }
        .summary-line { display:flex; justify-content:space-between; gap:14px; margin-bottom:13px; color:#657188; font-size:13px; }
        .summary-line strong { color:var(--ink); font-weight:650; }
        .summary-total { display:flex; justify-content:space-between; align-items:baseline; margin-top:20px; padding-top:17px; border-top:1px solid var(--line); }
        .summary-total span { color:#536078; font-size:13px; font-weight:650; }
        .summary-total strong { font-size:23px; letter-spacing:-.6px; }
        .trust-row { display:flex; align-items:flex-start; gap:10px; margin-top:17px; padding:13px; border-radius:10px; background:#f6f8fb; color:#68758a; font-size:11px; }
        .trust-row svg { flex:0 0 17px; color:var(--green); }
        .result-panel { max-width:650px; margin:12px auto; padding:38px; }
        .result-icon { width:52px; height:52px; display:grid; place-items:center; margin-bottom:20px; border-radius:16px; background:#edf4ff; color:var(--blue); }
        .result-icon.success { background:#eaf7f1; color:var(--green); }
        .result-status { display:inline-flex; padding:5px 10px; border-radius:99px; background:#edf4ff; color:#3157a8; font-size:12px; font-weight:750; text-transform:capitalize; }
        .result-status.captured { background:#eaf7f1; color:var(--green); }
        .result-status.failed { background:#fff0f0; color:var(--red); }
        .result-copy { margin:16px 0 24px; color:var(--muted); }
        .result-details { margin:0; padding:0; border-top:1px solid var(--line); }
        .result-details div { display:flex; justify-content:space-between; gap:20px; padding:13px 0; border-bottom:1px solid var(--line); font-size:13px; }
        .result-details dt { color:var(--muted); }
        .result-details dd { margin:0; text-align:right; font-weight:650; overflow-wrap:anywhere; }
        .back-link { display:inline-flex; margin-top:24px; color:var(--blue); font-size:13px; font-weight:700; text-decoration:none; }
        .redirect-panel { max-width:680px; margin:12px auto; padding:30px; }
        .redirect-panel h1 { font-size:25px; }
        @media (max-width:760px) { .page-shell{padding:28px 0 44px}.checkout-grid{grid-template-columns:1fr}.checkout-panel{padding:24px 20px}.summary-panel{order:-1}.summary-top{padding:18px 20px}.summary-body{padding:16px 20px 19px}.trust-row{display:none}.result-panel{padding:27px 22px} }
        @media (max-width:420px) { .header-inner,.page-shell,.site-footer{width:min(100% - 28px,1080px)}.secure-label{font-size:11px}.gateway-grid{grid-template-columns:1fr}.gateway-option{min-height:62px}.field-row{grid-template-columns:98px 1fr} }
    </style>
    @stack('styles')
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="{{ route('payment.checkout') }}" aria-label="{{ config('app.name', 'Checkout') }} home">
                <span class="brand-mark" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M5 7.5h14M7 4.5h10A2.5 2.5 0 0 1 19.5 7v10a2.5 2.5 0 0 1-2.5 2.5H7A2.5 2.5 0 0 1 4.5 17V7A2.5 2.5 0 0 1 7 4.5Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M8 14h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>
                <span>{{ config('app.name', 'Checkout') }}</span>
            </a>
            <span class="secure-label"><svg width="16" height="16" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 2.5 16 5v4.7c0 3.6-2.4 6.2-6 7.8-3.6-1.6-6-4.2-6-7.8V5l6-2.5Z" stroke="currentColor" stroke-width="1.5"/><path d="m7.4 9.8 1.7 1.7 3.6-3.7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>Secure checkout</span>
        </div>
    </header>
    <main class="page-shell">@yield('content')</main>
    <footer class="site-footer"><span>Payments handled securely by your selected provider.</span><span>{{ config('app.name', 'Checkout') }}</span></footer>
    @stack('scripts')
</body>
</html>
