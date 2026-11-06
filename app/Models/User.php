<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            $fields = array_values(array_intersect(array_keys($user->getChanges()), ['name', 'email', 'password']));
            if ($user->isStaff() && $fields) {
                AuditEvent::record('staff.profile_updated', $user, ['fields' => $fields]);
            }
        });
    }

    public const ADMIN_ROLES = ['super-admin', 'admin', 'editor'];

    public function isStaff(): bool
    {
        return in_array($this->admin_role, self::ADMIN_ROLES, true);
    }

    public function managesBusiness(): bool
    {
        return in_array($this->admin_role, ['super-admin', 'admin'], true);
    }

    // Deliberately exclude admin_role from public registration/profile mass assignment.
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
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
        ];
    }
}
