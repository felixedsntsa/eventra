<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'is_platform_admin' => 'boolean',
            'suspended_at' => 'datetime',
        ];
    }

    /**
     * Normalize email addresses so login, reset, and storage stay consistent.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => Str::lower($value),
        );
    }

    public function organizerProfile(): HasOne
    {
        return $this->hasOne(OrganizerProfile::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'attendee_id');
    }

    public function eventStaffAssignments(): HasMany
    {
        return $this->hasMany(EventStaff::class, 'user_id');
    }

    public function performedCheckIns(): HasMany
    {
        return $this->hasMany(CheckIn::class, 'checked_in_by');
    }

    public function isPlatformAdmin(): bool
    {
        return (bool) $this->getAttribute('is_platform_admin');
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }
}
