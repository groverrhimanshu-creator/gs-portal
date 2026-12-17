<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EtransferPayment extends Model
{
    protected $fillable = [
        'student_id', 'classes', 'amount', 'currency', 'reference', 'receipt_path', 'receipt_name',
        'student_note', 'status', 'reviewed_by', 'reviewed_at', 'review_note',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'reviewed_at' => 'datetime'];
    }

    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    public function isPending(): bool { return $this->status === 'pending'; }

    /** @return array{0:string,1:string} [css class, label] */
    public function badge(): array
    {
        return match ($this->status) {
            'approved' => ['ok', 'Approved'],
            'rejected' => ['late', 'Not accepted'],
            default => ['warn', 'Waiting for confirmation'],
        };
    }
}
