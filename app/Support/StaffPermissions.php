<?php

namespace App\Support;

use App\Models\User;

class StaffPermissions
{
    public const STAFF = ['super-admin', 'admin', 'editor'];

    public const BUSINESS = ['super-admin', 'admin'];

    public const OWNER = ['super-admin'];

    // One map powers fixed server Gates and the read-only permission matrix.
    // Object-dependent media restrictions remain an additional, separate Gate.
    public const ABILITIES = [
        'access-admin' => self::STAFF,
        'manage-business' => self::BUSINESS,
        'manage-capacity' => self::OWNER,
        'manage-users' => self::OWNER,
        'manage-communications' => self::BUSINESS,
        'configure-communications' => self::OWNER,
        'manage-email-templates' => self::STAFF,
        'approve-email-templates' => self::BUSINESS,
        'manage-site-settings' => self::BUSINESS,
        'manage-integrations' => self::OWNER,
        'manage-site-content' => self::STAFF,
        'publish-site-content' => self::BUSINESS,
        'manage-journal' => self::STAFF,
        'publish-journal' => self::BUSINESS,
        'manage-community' => self::STAFF,
        'publish-community' => self::BUSINESS,
        'manage-offerings' => self::STAFF,
        'publish-offerings' => self::BUSINESS,
        'manage-stories' => self::STAFF,
        'publish-stories' => self::BUSINESS,
        'manage-portfolio' => self::STAFF,
        'publish-portfolio' => self::BUSINESS,
        'manage-media' => self::STAFF,
        'delete-media' => self::BUSINESS,
    ];

    public static function allows(User $user, string $ability): bool
    {
        return $user->isStaff() && in_array($user->admin_role, self::ABILITIES[$ability] ?? [], true);
    }
}
