<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_TEACHER = 'teacher';
    public const ROLE_STUDENT = 'student';

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'country', 'timezone', 'grade',
        'subjects', 'currency', 'price_per_class', 'teacher_id', 'classes_balance',
        'credit', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'price_per_class' => 'decimal:2',
            'credit' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool { return $this->role === self::ROLE_ADMIN; }
    public function isTeacher(): bool { return $this->role === self::ROLE_TEACHER; }
    public function isStudent(): bool { return $this->role === self::ROLE_STUDENT; }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(self::class, 'teacher_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(self::class, 'teacher_id');
    }

    public function balanceEntries(): HasMany
    {
        return $this->hasMany(BalanceEntry::class, 'student_id')->latest();
    }

    /** A student can join classes only while they have paid classes left. */
    public function canJoinClasses(): bool
    {
        return $this->isStudent() && $this->is_active && $this->classes_balance > 0;
    }
}
