<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassFeedback extends Model
{
    protected $table = 'class_feedback';

    protected $fillable = ['class_session_id', 'user_id', 'role', 'rating', 'comment'];

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function session(): BelongsTo { return $this->belongsTo(ClassSession::class, 'class_session_id'); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
}
