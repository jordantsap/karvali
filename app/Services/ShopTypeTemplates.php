<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use Illuminate\Support\Facades\DB;

/**
 * Πρότυπα επιλογών ανά τύπο καταστήματος (E1 e-food).
 *
 * Ο ιδιοκτήτης πατά ένα κουμπί στη σελίδα επιλογών προϊόντος και
 * δημιουργούνται μόνο όσες ομάδες/επιλογές λείπουν (ταυτοποίηση με
 * ελληνικό τίτλο), με τίτλους el+en γραμμένους ρητά και στις δύο
 * γλώσσες. Ξαναπάτημα δεν διπλασιάζει και δεν πειράζει επεξεργασίες
 * του ιδιοκτήτη· μετά αλλάζει τιμές/υλικά ή διαγράφει ελεύθερα.
 */
class ShopTypeTemplates
{
    public const KEYS = ['food', 'coffee', 'grocery', 'clothing', 'general'];

    /**
     * @return array{groups_created:int, options_created:int}
     */
    public static function apply(Product $product, string $template): array
    {
        $definition = self::definitions()[$template] ?? [];
        $created = ['groups_created' => 0, 'options_created' => 0];
        if (!$definition) {
            return $created;
        }

        DB::transaction(function () use ($product, $definition, &$created) {
            $existingGroups = $product->optionGroups()
                ->with(['translations', 'options.translations'])->get();

            foreach ($definition as $groupIndex => $groupDef) {
                $group = $existingGroups->first(
                    fn ($g) => self::greekTitle($g) === $groupDef['title_el']
                );
                if (!$group) {
                    $group = new ProductOptionGroup([
                        'product_id' => $product->id,
                        'selection_type' => $groupDef['selection_type'],
                        'is_required' => $groupDef['is_required'],
                        'min_select' => $groupDef['min_select'],
                        'max_select' => $groupDef['max_select'],
                        'active' => 1,
                        'sort_order' => $groupIndex,
                    ]);
                    $group->translateOrNew('el')->title = $groupDef['title_el'];
                    $group->translateOrNew('en')->title = $groupDef['title_en'];
                    $group->save();
                    $group->setRelation('options', collect());
                    $existingGroups->push($group);
                    $created['groups_created']++;
                }

                $existingOptions = $group->options;
                foreach ($groupDef['options'] as $optionIndex => $optionDef) {
                    $exists = $existingOptions->contains(
                        fn ($o) => self::greekTitle($o) === $optionDef['title_el']
                    );
                    if ($exists) {
                        continue;
                    }
                    $option = new ProductOption([
                        'product_option_group_id' => $group->id,
                        'price_delta' => $optionDef['price_delta'],
                        'is_default' => $optionDef['is_default'] ?? false,
                        'active' => 1,
                        'sort_order' => $optionIndex,
                    ]);
                    $option->translateOrNew('el')->title = $optionDef['title_el'];
                    $option->translateOrNew('en')->title = $optionDef['title_en'];
                    $option->save();
                    $existingOptions->push($option);
                    $created['options_created']++;
                }
            }
        });

        return $created;
    }

    private static function greekTitle($model): ?string
    {
        return $model->translate('el', false)?->title;
    }

    private static function group(string $el, string $en, string $type, bool $required, int $min, ?int $max, array $options): array
    {
        return [
            'title_el' => $el, 'title_en' => $en, 'selection_type' => $type,
            'is_required' => $required, 'min_select' => $min, 'max_select' => $max,
            'options' => array_map(fn ($o) => [
                'title_el' => $o[0], 'title_en' => $o[1],
                'price_delta' => $o[2] ?? 0, 'is_default' => $o[3] ?? false,
            ], $options),
        ];
    }

    public static function definitions(): array
    {
        $single = ProductOptionGroup::TYPE_SINGLE;
        $multiple = ProductOptionGroup::TYPE_MULTIPLE;

        return [
            'food' => [
                self::group('Ψωμί', 'Bread', $single, true, 1, 1, [
                    ['Λευκό', 'White', 0, true], ['Ολικής', 'Whole wheat'],
                    ['Μπριός', 'Brioche', 0.50],
                ]),
                self::group('Σάλτσα', 'Sauce', $multiple, false, 0, 2, [
                    ['Τζατζίκι', 'Tzatziki'], ['Μουστάρδα', 'Mustard'],
                    ['Κέτσαπ', 'Ketchup'], ['Μαγιονέζα', 'Mayonnaise'],
                ]),
                self::group('Υλικά', 'Ingredients', $multiple, false, 0, null, [
                    ['Ντομάτα', 'Tomato'], ['Κρεμμύδι', 'Onion'],
                    ['Μαρούλι', 'Lettuce'], ['Πατάτες', 'Fries'],
                ]),
                self::group('Έξτρα', 'Extras', $multiple, false, 0, null, [
                    ['Τυρί', 'Cheese', 0.50], ['Μπέικον', 'Bacon', 1.00],
                    ['Διπλό κρέας', 'Double meat', 2.00], ['Αυγό', 'Egg', 0.50],
                ]),
            ],
            'coffee' => [
                self::group('Ζάχαρη', 'Sugar', $single, true, 1, 1, [
                    ['Χωρίς ζάχαρη', 'No sugar'], ['Λίγη', 'Little sugar'],
                    ['Μέτρια', 'Medium sugar', 0, true], ['Γλυκός', 'Sweet'],
                ]),
                self::group('Γάλα', 'Milk', $single, false, 0, 1, [
                    ['Χωρίς γάλα', 'No milk', 0, true], ['Με γάλα', 'With milk'],
                    ['Γάλα αμυγδάλου', 'Almond milk', 0.50],
                ]),
                self::group('Μέγεθος', 'Size', $single, false, 0, 1, [
                    ['Μικρό', 'Small', -0.50], ['Κανονικό', 'Regular', 0, true],
                    ['Μεγάλο', 'Large', 0.70],
                ]),
                self::group('Θερμοκρασία', 'Temperature', $single, false, 0, 1, [
                    ['Ζεστός', 'Hot', 0, true], ['Κρύος', 'Cold'],
                ]),
            ],
            'grocery' => [
                self::group('Βάρος', 'Weight', $single, false, 0, 1, [
                    ['250 γρ.', '250 g'], ['500 γρ.', '500 g', 0, true],
                    ['1 κιλό', '1 kg'],
                ]),
                self::group('Μάρκα', 'Brand', $single, false, 0, 1, [
                    ['Τοπική', 'Local', 0, true], ['Επώνυμη', 'Branded'],
                ]),
            ],
            'clothing' => [
                self::group('Μέγεθος', 'Size', $single, true, 1, 1, [
                    ['S', 'S'], ['M', 'M', 0, true], ['L', 'L'], ['XL', 'XL'],
                ]),
                self::group('Χρώμα', 'Color', $single, false, 0, 1, [
                    ['Μαύρο', 'Black', 0, true], ['Λευκό', 'White'],
                    ['Μπλε', 'Blue'], ['Κόκκινο', 'Red'],
                ]),
            ],
            'general' => [],
        ];
    }
}
