<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Stripe Checkout (hosted page): the student picks how many classes, pays on Stripe,
 * and we credit the classes when Stripe confirms. Crediting is idempotent, so the
 * success page and the webhook can both call it safely.
 */
class StripeService
{
    public const MIN_CLASSES = 1;
    public const MAX_CLASSES = 100;

    public function __construct(private BalanceService $balance) {}

    private function client(): \Stripe\StripeClient
    {
        if (!class_exists(\Stripe\StripeClient::class)) {
            throw new RuntimeException('Card payments are not installed yet. Run: composer require stripe/stripe-php');
        }
        if (!config('services.stripe.secret')) {
            throw new RuntimeException('Stripe is not set up yet. Add STRIPE_SECRET to .env.');
        }

        return new \Stripe\StripeClient(config('services.stripe.secret'));
    }

    /** Price for N classes in major units, calculated in whole cents to avoid rounding errors. */
    public function totalFor(User $student, int $qty): float
    {
        return ((int) round((float) $student->price_per_class * 100) * $qty) / 100;
    }

    /** @return string Stripe-hosted checkout URL to send the student to */
    public function checkoutUrl(User $student, int $qty): string
    {
        if ($qty < self::MIN_CLASSES || $qty > self::MAX_CLASSES) {
            throw new RuntimeException('Choose between ' . self::MIN_CLASSES . ' and ' . self::MAX_CLASSES . ' classes.');
        }
        if (!$student->price_per_class || (float) $student->price_per_class <= 0) {
            throw new RuntimeException('Your price per class is not set yet. Please contact your coordinator.');
        }

        $unit = (int) round((float) $student->price_per_class * 100);
        $currency = strtolower($student->currency ?: 'usd');

        $session = $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            ...(filled($student->email) ? ['customer_email' => $student->email] : []),
            'client_reference_id' => (string) $student->id,
            'line_items' => [[
                'quantity' => $qty,
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => $unit,
                    'product_data' => ['name' => 'Online classes', 'description' => $qty . ' ' . str('class')->plural($qty) . ' at ' . strtoupper($currency) . ' ' . number_format($unit / 100, 2) . ' each'],
                ],
            ]],
            'metadata' => ['student_id' => (string) $student->id, 'classes' => (string) $qty],
            // {CHECKOUT_SESSION_ID} must stay literal: Stripe replaces it.
            'success_url' => route('student.billing.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('student.billing.index') . '?cancelled=1',
        ]);

        Payment::create([
            'student_id' => $student->id,
            'stripe_session_id' => $session->id,
            'classes_requested' => $qty,
            'amount' => $unit * $qty / 100,
            'currency' => strtoupper($currency),
            'status' => 'pending',
        ]);

        return $session->url;
    }

    /**
     * Ask Stripe whether this session was paid and, if so, add the classes (once only).
     * Returns the Payment when it is paid, null when it is not (yet).
     */
    public function fulfill(string $sessionId): ?Payment
    {
        $session = $this->client()->checkout->sessions->retrieve($sessionId);
        if ($session->payment_status !== 'paid') {
            return null;
        }

        return DB::transaction(function () use ($session) {
            $payment = Payment::where('stripe_session_id', $session->id)->lockForUpdate()->first();
            if (!$payment) {
                Log::warning('Stripe paid session without a local payment row: ' . $session->id);
                return null;
            }
            if ($payment->status === 'paid') {
                return $payment; // already credited
            }
            if ((int) $session->amount_total !== (int) round(((float) $payment->amount) * 100)) {
                Log::error('Stripe amount mismatch for ' . $session->id);
                return null;
            }

            $student = User::findOrFail($payment->student_id);
            $result = $this->balance->recordPayment($student, (float) $payment->amount, 'Stripe card', 'Checkout ' . $session->id, null, 'stripe');
            $payment->update([
                'status' => 'paid',
                'classes_added' => $result['classes'],
                'stripe_payment_intent' => is_string($session->payment_intent) ? $session->payment_intent : null,
                'paid_at' => now(),
            ]);

            return $payment;
        });
    }

    public function markExpired(string $sessionId): void
    {
        Payment::where('stripe_session_id', $sessionId)->where('status', 'pending')->update(['status' => 'failed']);
    }
}
