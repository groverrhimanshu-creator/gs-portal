<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Homework extends Model
{
    protected $table = 'homeworks';

    /** Allowed upload types and size (KB), used by every upload form. */
    public const FILE_RULES = ['file', 'max:10240', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,txt,zip'];

    protected $fillable = [
        'student_id', 'teacher_id', 'type', 'title', 'instructions', 'due_date',
        'attachment_path', 'attachment_name', 'submission_path', 'submission_name',
        'submission_note', 'submitted_at', 'status', 'feedback', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }

    public function isOverdue(): bool
    {
        return $this->type === 'assigned' && $this->status === 'assigned' && $this->due_date && $this->due_date->isPast() && !$this->due_date->isToday();
    }

    /** @return array{0:string,1:string} [pill class, label] */
    public function badge(): array
    {
        return match (true) {
            $this->status === 'reviewed' => ['ok', 'Reviewed'],
            $this->status === 'submitted' => ['info', $this->type === 'school' ? 'Sent to teacher' : 'Submitted'],
            $this->isOverdue() => ['late', 'Overdue'],
            default => ['warn', 'To do'],
        };
    }

    /** Admin sees all, teacher sees their students' work, student sees their own. */
    public function canBeSeenBy(User $u): bool
    {
        return $u->isAdmin()
            || ($u->isTeacher() && $this->teacher_id === $u->id)
            || ($u->isStudent() && $this->student_id === $u->id);
    }
}
