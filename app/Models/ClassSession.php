<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ClassSession extends Model
{
    /** Teacher may join this many minutes after start before being marked late. */
    public const GRACE_MINUTES = 3;
    /** Coordinator is alerted when nobody from the teacher side has joined after this long. */
    public const NO_SHOW_MINUTES = 15;
    /** Classes cannot be created/changed/cancelled this close to start (coordinator can override). */
    public const LOCK_HOURS = 8;
    /** Join button opens this many minutes before start. */
    public const EARLY_JOIN_MINUTES = 10;

    protected $fillable = [
        'student_id', 'teacher_id', 'subject', 'starts_at', 'duration_minutes', 'status',
        'meet_link', 'recording_url', 'calendar_event_id', 'teacher_joined_at', 'student_joined_at',
        'completed_at', 'completed_by', 'created_by',
        'reschedule_count', 'rescheduled_at', 'original_starts_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'teacher_joined_at' => 'datetime',
            'student_joined_at' => 'datetime',
            'completed_at' => 'datetime',
            'rescheduled_at' => 'datetime',
            'original_starts_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }

    public function endsAt(): Carbon
    {
        return $this->starts_at->copy()->addMinutes($this->duration_minutes);
    }

    /** Start time shown in someone's own time zone. */
    public function startsFor(User $user): Carbon
    {
        return $this->starts_at->copy()->timezone($user->timezone ?: 'UTC');
    }

    public function feedback(): HasMany { return $this->hasMany(ClassFeedback::class); }

    public function isScheduled(): bool { return $this->status === 'scheduled'; }

    /** True once the time or teacher has been changed after booking. */
    public function isRescheduled(): bool { return (int) $this->reschedule_count > 0; }

    /** True when it is too late for normal changes. */
    public function isLocked(): bool
    {
        return $this->starts_at->lt(now()->addHours(self::LOCK_HOURS));
    }

    public function isJoinable(): bool
    {
        return $this->isScheduled()
            && now()->gte($this->starts_at->copy()->subMinutes(self::EARLY_JOIN_MINUTES))
            && now()->lte($this->endsAt());
    }

    public function teacherLateMinutes(): int
    {
        if (!$this->teacher_joined_at) {
            return 0;
        }
        $mins = (int) floor($this->starts_at->diffInSeconds($this->teacher_joined_at, false) / 60);

        return $mins > self::GRACE_MINUTES ? $mins : 0;
    }

    public function isNoShow(): bool
    {
        return $this->isScheduled()
            && !$this->teacher_joined_at
            && now()->gte($this->starts_at->copy()->addMinutes(self::NO_SHOW_MINUTES));
    }

    /** @return array{0:string,1:string} [css class, label] */
    public function teacherBadge(): array
    {
        if ($this->status === 'cancelled') return ['mute', 'Cancelled'];
        if ($this->teacher_joined_at) {
            $late = $this->teacherLateMinutes();
            return $late > 0 ? ['late', "Joined {$late} min late"] : ['ok', 'Joined on time'];
        }
        if ($this->isNoShow()) return ['late', 'No show'];
        if (now()->gte($this->starts_at->copy()->addMinutes(self::GRACE_MINUTES)) && $this->isScheduled()) return ['warn', 'Not joined yet'];
        return ['mute', 'Waiting'];
    }

    /** @return array{0:string,1:string} */
    public function statusBadge(): array
    {
        return match ($this->status) {
            'completed' => ['ok', 'Completed'],
            'cancelled' => ['mute', 'Cancelled'],
            default => $this->isJoinable() ? ['info', 'Live window'] : (now()->gt($this->endsAt()) ? ['warn', 'Needs completing'] : ['mute', 'Scheduled']),
        };
    }
}
