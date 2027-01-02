<?php

namespace App\Services;

use App\Models\User;

/**
 * One eligibility rule for personal buying/booking pages:
 * Customer + every owner role, same account/email.
 * Blogger/Admin/Super-Admin need an eligible role too.
 */
class PersonalAccess
{
    public const ROLES = [
        'Customer',
        'Company/Products Owner',
        'Accommodation/Rooms Owner',
        'Venue/Events Owner',
        'Group/Events Owner',
    ];

    public static function allowed(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(self::ROLES);
    }

    public static function authorize(?User $user): void
    {
        abort_unless(self::allowed($user), 403);
    }
}
