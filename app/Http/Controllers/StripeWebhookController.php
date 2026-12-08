<?php

namespace App\Http\Controllers;

use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Backup path: Stripe tells us about payments even if the student closes the browser. */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripeService $stripe)
    {
        if (!class_exists(\Stripe\Webhook::class)) {
            return response('stripe-php missing', 500);
        }

        try {
            $event = \Stripe\Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                (string) config('services.stripe.webhook_secret'),
            );
        } catch (\Throwable $e) {
            Log::warning('Stripe webhook rejected: ' . $e->getMessage());
            return response('invalid', 400);
        }

        $object = $event->data->object;

        try {
            match ($event->type) {
                'checkout.session.completed', 'checkout.session.async_payment_succeeded' => $stripe->fulfill($object->id),
                'checkout.session.expired', 'checkout.session.async_payment_failed' => $stripe->markExpired($object->id),
                default => null,
            };
        } catch (\Throwable $e) {
            report($e);
            return response('retry', 500); // Stripe retries later
        }

        return response('ok');
    }
}
