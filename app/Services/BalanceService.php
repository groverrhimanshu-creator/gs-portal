<?php

namespace App\Services;

use App\Models\BalanceEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * All class-balance changes go through here so every change is logged.
 * Week 2 will call adjust($student, -1, 'class_completed') when a class is completed.
 * Week 3 will call recordPayment() from the Stripe webhook as well.
 */
class BalanceService
{
    /**
     * Money received -> classes. Example: $130.00 at $13.00 per class = 10 classes.
     * Any leftover money is kept as credit and used on the next payment.
     *
     * @return array{classes:int, leftover:float}
     */
    public function recordPayment(
        User $student,
        float $amount,
        string $method,
        ?string $note = null,
        ?int $createdBy = null,
        string $reason = 'manual_payment',
    ): array {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        return DB::transaction(function () use ($student, $amount, $method, $note, $createdBy, $reason) {
            $s = User::whereKey($student->id)->lockForUpdate()->firstOrFail();

            if (!$s->price_per_class || (float) $s->price_per_class <= 0) {
                throw new InvalidArgumentException('Set a price per class for this student first.');
            }

            $rate = (int) round(((float) $s->price_per_class) * 100);
            $cents = (int) round(($amount + (float) $s->credit) * 100);
            $classes = intdiv($cents, $rate);
            $leftover = ($cents % $rate) / 100;

            if ($classes < 1) {
                throw new InvalidArgumentException(
                    'That amount is less than the price of one class (' . $s->currency . ' ' . $s->price_per_class . ').'
                );
            }

            $s->classes_balance += $classes;
            $s->credit = $leftover;
            if ($s->classes_balance > 2) {
                $s->payment_reminder_at = null; // paid up: allow a fresh reminder next time
            }
            $s->save();

            BalanceEntry::create([
                'student_id' => $s->id,
                'change' => $classes,
                'balance_after' => $s->classes_balance,
                'reason' => $reason,
                'amount' => $amount,
                'currency' => $s->currency,
                'method' => $method,
                'note' => $note,
                'created_by' => $createdBy,
            ]);

            // Receipt email goes out only after the payment is safely saved; a mail problem never blocks the payment.
            DB::afterCommit(function () use ($s, $classes, $amount, $method) {
                if (blank($s->email)) {
                    return; // no email address on file (login by username only)
                }
                try {
                    \Illuminate\Support\Facades\Mail::to($s->email)->send(new \App\Mail\PaymentReceivedMail($s, $classes, $amount, $method));
                } catch (\Throwable $e) {
                    report($e);
                }
            });

            return ['classes' => $classes, 'leftover' => $leftover];
        });
    }

    /** Add or remove classes directly (opening balance, completed class, correction). */
    public function adjust(User $student, int $change, string $reason, ?string $note = null, ?int $createdBy = null): BalanceEntry
    {
        return DB::transaction(function () use ($student, $change, $reason, $note, $createdBy) {
            $s = User::whereKey($student->id)->lockForUpdate()->firstOrFail();
            $s->classes_balance = max(0, $s->classes_balance + $change);
            $s->save();

            return BalanceEntry::create([
                'student_id' => $s->id,
                'change' => $change,
                'balance_after' => $s->classes_balance,
                'reason' => $reason,
                'note' => $note,
                'created_by' => $createdBy,
            ]);
        });
    }
}
