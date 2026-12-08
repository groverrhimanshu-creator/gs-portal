# Week 3: Stripe card payments + nicer popups

## What changed
- SweetAlert2 dialogs replace the browser's plain confirm boxes; success/error messages appear as toasts.
- Radio buttons are now clean option cards.
- Students: Billing page (buy 5/10/20/40 or any number of classes), and the low-balance popup now has a working "Pay by card".
- Coordinator: Payments page (card + manual payments, monthly total per currency, who needs to pay).

## 1. Copy files
Copy everything in this zip into C:\xampp\htdocs\gs-portal (replace when asked):
public/, resources/, app/, database/, routes/web.php

## 2. Install and migrate
    composer require stripe/stripe-php
    php artisan migrate
    php artisan view:clear

## 3. Stripe keys
Use TEST keys first: https://dashboard.stripe.com/test/apikeys  (toggle "Test mode" on).
.env:
    STRIPE_SECRET=sk_test_xxxxxxxx
    STRIPE_WEBHOOK_SECRET=whsec_xxxxxxxx      # only needed for step 5

config/services.php: add inside the returned array (next to the 'meet' block):

        'stripe' => [
            'secret' => env('STRIPE_SECRET'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        ],

Then: php artisan config:clear

## 4. Test it (works without the webhook)
1. Sign in as aarav@example.com / password. The popup (or Billing page) shows the price (12.75) and quantity buttons.
2. Pick 10 classes, press "Pay by card". On Stripe's page use test card 4242 4242 4242 4242, any future date, any CVC.
3. You return to the portal with "Payment received. 10 classes added." and the balance goes up.
4. Coordinator > Payments shows the payment as "Card". Student > Billing > History shows it too.
5. Refresh the success page: no double credit (it is safe to repeat).
6. Press Cancel on Stripe's page: back to Billing, nothing charged.

## 5. Webhook (needed on the live server, optional locally)
It credits classes even if the student closes the browser right after paying.
a) Exempt the URL from CSRF in bootstrap/app.php, inside ->withMiddleware(function (Middleware $middleware) { ... }):

        $middleware->validateCsrfTokens(except: ['stripe/webhook']);

b) Local test with the Stripe CLI:
        stripe listen --forward-to http://127.0.0.1:8000/stripe/webhook
   copy the whsec_... it prints into STRIPE_WEBHOOK_SECRET.
c) Live: Stripe Dashboard > Developers > Webhooks > Add endpoint
        URL: https://portal.yourdomain.com/stripe/webhook
        Events: checkout.session.completed, checkout.session.async_payment_succeeded, checkout.session.expired
   put its signing secret in the live .env.

## Notes for the client
- Charge currency = the currency set on each student (USD, CAD or INR). A Canadian Stripe account can charge in all three if enabled in the Stripe dashboard.
- Stripe fees apply per payment; manual payments (bank, cash, UPI) still go through "Record manual payment".
- Auto top-up (charge again automatically at 0 classes) is not included; it needs saved cards and is planned for Phase 2.
