<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
        static::saving(function (User $user) {
            if ($user->hasStaffRole()) {
                $user->was_staff = true;
            }
            if ($user->exists && $user->isDirty(['name', 'email', 'password', 'admin_role', 'is_active', 'password_setup_required'])) {
                $user->staff_version = (int) ($user->getOriginal('staff_version') ?? 1) + 1;
            }
            if ($user->exists && $user->isDirty(['email', 'password', 'admin_role', 'is_active', 'password_setup_required'])) {
                $user->auth_version = (int) ($user->getOriginal('auth_version') ?? 1) + 1;
                $user->remember_token = Str::random(60);
            }
        });
        static::updated(function (User $user) {
            if ($user->wasChanged('auth_version')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
                DB::table('password_reset_tokens')->whereIn('email', array_unique([$user->getOriginal('email'), $user->email]))->delete();
            }
            $fields = array_values(array_intersect(array_keys($user->getChanges()), ['name', 'email', 'password']));
            if ($user->isStaff() && $fields) {
                AuditEvent::record('staff.profile_updated', $user, ['fields' => $fields]);
            }
        });
    }

    public const ADMIN_ROLES = ['super-admin', 'admin', 'editor'];

    public function isStaff(): bool
    {
        return $this->accountReady() && $this->hasStaffRole();
    }

    public function hasStaffRole(): bool
    {
        return in_array($this->admin_role, self::ADMIN_ROLES, true);
    }

    public function accountReady(): bool
    {
        return (bool) ($this->is_active ?? true) && ! $this->password_setup_required;
    }

    public function managesBusiness(): bool
    {
        return $this->isStaff() && in_array($this->admin_role, ['super-admin', 'admin'], true);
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
        'auth_version',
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
            'is_active' => 'boolean',
            'was_staff' => 'boolean',
            'password_setup_required' => 'boolean',
            'staff_version' => 'integer',
            'auth_version' => 'integer',
            'last_login_at' => 'datetime',
        ];
    }

    public function sendPasswordResetNotification($token): void
    {
        if ($this->accountReady()) {
            parent::sendPasswordResetNotification($token);
        }
    }
}
