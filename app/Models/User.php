<?php

namespace App\Models;

use App\Models\Enrollment;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Str;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'must_change_password',
        'suspended_at',
        'suspension_reason',
        'is_primary_admin',
        'last_login_at',
        'last_login_ip',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'suspended_at' => 'datetime',
            'is_primary_admin' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courseReviews()
    {
        return $this->hasMany(CourseReviews::class);
    }

    /**
     * Active enrollment check used to gate course reviews.
     */
    public function hasActiveEnrollment(int $courseId): bool
    {
        return $this->enrollments()
            ->where('course_id', $courseId)
            ->where('active', true)
            ->exists();
    }

    /**
     * An educator ("creator") is a user whose email is registered in the
     * creators table (the canonical link), or who carries the creator/admin
     * role, or who is linked via creators.user_id. Any one match grants
     * creator access — this keeps old and new rows working.
     */
    public function isCreator(): bool
    {
        if (in_array($this->role ?? null, ['creator', 'admin'], true)) {
            return true;
        }

        if (Creators::where('email', $this->email)->exists()) {
            return true;
        }

        return $this->id
            && Creators::where('user_id', $this->id)->exists();
    }

    public function isAdmin(): bool
    {
        return ($this->role ?? null) === 'admin';
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function isPrimaryAdmin(): bool
    {
        return (bool) ($this->is_primary_admin ?? false);
    }

    public function creatorProfile()
    {
        return $this->hasOne(Creators::class, 'user_id');
    }

    /**
     * Queue account emails so a slow/unavailable mail server never blocks
     * login, registration or password reset. Both notifications use the
     * branded Crescias template registered in AppServiceProvider. They are
     * queued after the surrounding DB transaction commits.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify((new QueuedVerifyEmail)->afterCommit());
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify((new QueuedResetPassword($token))->afterCommit());
    }
}
