<?php

namespace App\Services;

/**
 * Εμφανιζόμενο όνομα ρόλου. Το πραγματικό όνομα στη βάση/Spatie
 * ΔΕΝ αλλάζει (π.χ. 'Group/Events Owner'), ώστε κανένας έλεγχος
 * ρόλου να μην σπάσει· αλλάζει μόνο ό,τι βλέπει ο χρήστης.
 */
class RoleDisplay
{
    public static function name(?string $name): string
    {
        if (in_array($name, ['Group/Events Owner', 'Group/Event Owner'], true)) {
            return __('panel.role_club_events_owner');
        }

        return (string) $name;
    }
}
