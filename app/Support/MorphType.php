<?php

namespace App\Support;

use App\Models\Accommodation;
use App\Models\Company;
use App\Models\Event;
use App\Models\Group;
use App\Models\Post;
use App\Models\Product;
use App\Models\Room;
use App\Models\Venue;

/**
 * Whitelist τύπων για σχόλια/likes.
 *
 * Οι φόρμες έστελναν παλιά ονόματα (App\Company) ενώ οι σχέσεις morphMany
 * ψάχνουν App\Models\Company, οπότε σχόλια/likes δεν φαίνονταν ποτέ.
 * Δεχόμαστε σύντομο (Company), παλιό (App\Company) και κανονικό
 * (App\Models\Company) όνομα, αλλά αποθηκεύουμε πάντα το κανονικό
 * και μόνο για τύπους της λίστας — τίποτε άλλο δεν περνάει.
 */
class MorphType
{
    public const ALLOWED = [
        Post::class,
        Company::class,
        Accommodation::class,
        Product::class,
        Event::class,
        Group::class,
        Room::class,
        Venue::class,
    ];

    /** Επιστρέφει το κανονικό class name ή null αν δεν είναι στη whitelist. */
    public static function normalize($type): ?string
    {
        if (!is_string($type)) {
            return null;
        }
        $candidate = strtolower(ltrim(trim($type), '\\'));
        foreach (self::ALLOWED as $class) {
            $short = strtolower(class_basename($class));
            if ($candidate === $short
                || $candidate === 'app\\' . $short
                || $candidate === strtolower($class)) {
                return $class;
            }
        }
        return null;
    }

    /** Υπάρχει πραγματικά το αντικείμενο που σχολιάζεται/γίνεται like; */
    public static function targetExists(string $class, $id): bool
    {
        return $class::query()->whereKey($id)->exists();
    }
}
