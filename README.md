# Multi payment gateway demo

This Laravel app uses the installed `codersandip/laravel-multi-payment-gateway` package to start and verify checkout sessions for Razorpay, Stripe, PayU, and Cashfree. Each payment is also stored in the package's `payment_transactions` table.

Local development defaults to demo mode when `APP_ENV=local`. This shows all four choices and simulates a captured transaction without contacting a provider. Set `PAYMENT_DEMO_MODE=false` to use configured sandbox credentials and the package drivers.

## Run locally

1. For a local UI flow, leave demo mode enabled. For provider testing, set `PAYMENT_DEMO_MODE=false` and add sandbox credentials for at least one provider to `.env`. Variable names are listed in `.env.example`.
2. Set `APP_URL` to the URL you use to open this app.
3. Run `php artisan migrate`.
4. Run `php artisan serve`.
5. Open `http://127.0.0.1:8000/checkout`, enter an amount and email, choose a configured provider, and continue.

In real gateway mode, only providers with their required credentials appear in checkout. Use provider test credentials while developing.

## Routes

- `GET /checkout` shows the payment form.
- `POST /payment/create` creates a package checkout session for the selected provider.
- `POST /payment/verify/{gateway}` verifies the Razorpay or Cashfree browser return with the provider.
- `GET|POST /api/payment/return/{gateway}` receives PayU's server return.
- `POST /api/webhooks/payments/{gateway}` receives signed gateway webhooks.
- `GET /payment/result/{receipt}` shows the stored transaction status.

Stripe Checkout returns to `/checkout` with its session ID; the app retrieves the session and verifies its PaymentIntent through the package before marking it captured. Webhook URLs must be reachable from the provider, so a local `localhost` server needs a public development tunnel to receive webhooks.
