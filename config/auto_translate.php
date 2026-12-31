<?php
return [
    'enabled' => env('AUTO_TRANSLATE', true),
    // MyMemory: δωρεάν, χωρίς κλειδί. Email προαιρετικό για μεγαλύτερο όριο.
    'email' => env('AUTO_TRANSLATE_EMAIL'),
    'models' => [
        App\Models\Venue::class, App\Models\Event::class, App\Models\Company::class,
        App\Models\Product::class, App\Models\Accommodation::class, App\Models\Room::class,
        App\Models\Group::class, App\Models\Post::class,
        App\Models\AccommodationType::class, App\Models\RoomType::class,
        App\Models\CompanyType::class, App\Models\ProductType::class,
        App\Models\GroupType::class, App\Models\PostType::class,
        App\Models\Amenity::class, App\Models\Attribute::class,
        App\Models\Plan::class,
        App\Models\ProductOptionGroup::class, App\Models\ProductOption::class,
        App\Models\ProductTypeOptionGroup::class, App\Models\ProductTypeOption::class,
    ],
    // Μοντέλα των οποίων ο τίτλος ΔΕΝ είναι μοναδικός στον πίνακα:
    // οι επιλογές προϊόντος επαναλαμβάνονται φυσικά («Μεγάλο», «Μέγεθος»)
    // σε πολλά προϊόντα, οπότε δεν παίρνουν επίθεμα γλώσσας (EL)/(EN).
    'dedupe_unique_exempt' => [
        App\Models\ProductOptionGroup::class, App\Models\ProductOption::class,
        App\Models\Translations\ProductOptionGroupTranslation::class,
        App\Models\Translations\ProductOptionTranslation::class,
        App\Models\ProductTypeOptionGroup::class, App\Models\ProductTypeOption::class,
        App\Models\Translations\ProductTypeOptionGroupTranslation::class,
        App\Models\Translations\ProductTypeOptionTranslation::class,
    ],
];
