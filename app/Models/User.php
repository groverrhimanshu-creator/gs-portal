<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Support\PeopleSheet;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_TEACHER = 'teacher';
    public const ROLE_STUDENT = 'student';

    protected $fillable = [
        'name', 'username', 'email', 'password', 'student_code', 'is_head', 'must_change_password',
        'email_verified_at', 'role', 'phone', 'country', 'timezone', 'grade',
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
            'is_head' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function isAdmin(): bool { return $this->role === self::ROLE_ADMIN; }
    /** The head coordinator holds the main rights (see README-PEOPLE.md). */
    public function isHead(): bool { return $this->role === self::ROLE_ADMIN && $this->is_head; }
    public function isTeacher(): bool { return $this->role === self::ROLE_TEACHER; }
    public function isStudent(): bool { return $this->role === self::ROLE_STUDENT; }

    /** What people type to sign in: username if they have one, otherwise email. */
    public function getLoginIdAttribute(): string
    {
        return $this->username ?: (string) $this->email;
    }

    /** Free username built from a name: neha.parihar, then neha.parihar2 ... */
    public static function makeUsername(string $name, ?int $ignoreId = null): string
    {
        $base = PeopleSheet::usernameBase($name);
        $taken = static::query()
            ->where('username', 'like', $base . '%')
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->pluck('username')->flip()->all();

        return PeopleSheet::uniqueUsername($base, $taken);
    }

    /** Finds a person from what a coordinator typed: email, username, Student ID or exact full name. */
    public static function findByLogin(string $role, string $typed): ?self
    {
        $typed = trim($typed);
        if ($typed === '') {
            return null;
        }
        $q = static::query()->where('role', $role);

        if (str_contains($typed, '@')) {
            return $q->where('email', strtolower($typed))->first();
        }
        if ($found = (clone $q)->where('username', PeopleSheet::loginKey($typed))->first()) {
            return $found;
        }
        // "test_student" and "test student" both reach "test.student"
        if ($found = (clone $q)->where('username', PeopleSheet::loginKey(str_replace('_', '.', $typed)))->first()) {
            return $found;
        }
        if ($role === self::ROLE_STUDENT && ctype_digit($typed) && ($found = (clone $q)->where('student_code', $typed)->first())) {
            return $found;
        }
        $byName = (clone $q)->whereRaw('lower(name) = ?', [strtolower($typed)])->limit(2)->get();

        return $byName->count() === 1 ? $byName->first() : null; // two people with one name: ask for the username
    }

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
