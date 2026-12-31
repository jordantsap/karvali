<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Πρότυπα ερωτήσεων παραγγελίας ανά κατηγορία προϊόντος (E1b).
 *
 * Το πρότυπο της κατηγορίας ΑΝΤΙΓΡΑΦΕΤΑΙ στις ομάδες/επιλογές του
 * προϊόντος κατά τη δημιουργία (ταυτοποίηση με ελληνικό τίτλο, ώστε
 * ξανααντιγραφή να μην διπλασιάζει). Μετά ο ιδιοκτήτης επεξεργάζεται
 * το αντίγραφο του μαγαζιού του· αλλαγή προτύπου κατηγορίας δεν
 * πειράζει υπάρχοντα προϊόντα. Ίδια λογική για τις custom ομάδες που
 * γράφονται inline στη σελίδα δημιουργίας προϊόντος.
 */
class CategoryOptionTemplates
{
    /**
     * Αντιγραφή προτύπου κατηγορίας σε προϊόν.
     *
     * @return array{groups_created:int, options_created:int}
     */
    public static function copyToProduct(Product $product, ProductType $type): array
    {
        $type->loadMissing([
            'optionTemplateGroups.translations',
            'optionTemplateGroups.options.translations',
        ]);

        $definition = $type->optionTemplateGroups->map(fn ($group) => [
            'title_el' => self::titleIn($group, 'el'),
            'title_en' => self::titleIn($group, 'en'),
            'selection_type' => $group->selection_type,
            'is_required' => (bool) $group->is_required,
            'min_select' => (int) $group->min_select,
            'max_select' => $group->max_select !== null ? (int) $group->max_select : null,
            'active' => (bool) $group->active,
            'sort_order' => (int) $group->sort_order,
            'options' => $group->options->map(fn ($option) => [
                'title_el' => self::titleIn($option, 'el'),
                'title_en' => self::titleIn($option, 'en'),
                'price_delta' => (float) $option->price_delta,
                'is_default' => (bool) $option->is_default,
                'active' => (bool) $option->active,
                'sort_order' => (int) $option->sort_order,
            ])->all(),
        ])->all();

        return self::createGroups($product, $definition);
    }

    /**
     * Δημιουργία custom ομάδων (inline στη δημιουργία προϊόντος).
     * Τα δεδομένα περνούν πρώτα από validateCustomGroups().
     *
     * @return array{groups_created:int, options_created:int}
     */
    public static function createCustomGroups(Product $product, array $groups): array
    {
        return self::createGroups($product, $groups);
    }

    /**
     * Κοινή δημιουργία ομάδων/επιλογών προϊόντος από ορισμό.
     * Υπάρχουσα ομάδα/επιλογή με ίδιο ελληνικό τίτλο δεν ξαναφτιάχνεται
     * και δεν πειράζεται (επεξεργασίες ιδιοκτήτη μένουν).
     */
    private static function createGroups(Product $product, array $definition): array
    {
        $created = ['groups_created' => 0, 'options_created' => 0];
        if (!$definition) {
            return $created;
        }

        DB::transaction(function () use ($product, $definition, &$created) {
            $existingGroups = $product->optionGroups()
                ->with(['translations', 'options.translations'])->get();

            foreach ($definition as $groupIndex => $groupDef) {
                $greek = $groupDef['title_el'] ?? $groupDef['title_en'] ?? null;
                if ($greek === null || trim((string) $greek) === '') {
                    continue;
                }
                $group = $existingGroups->first(
                    fn ($g) => self::greekTitle($g) === $groupDef['title_el']
                        || ($groupDef['title_el'] === null
                            && self::titleIn($g, 'en') === $groupDef['title_en'])
                );
                if (!$group) {
                    $group = new ProductOptionGroup([
                        'product_id' => $product->id,
                        'selection_type' => $groupDef['selection_type'],
                        'is_required' => $groupDef['is_required'],
                        'min_select' => $groupDef['min_select'],
                        'max_select' => $groupDef['max_select'],
                        'active' => $groupDef['active'] ?? true,
                        'sort_order' => $groupDef['sort_order'] ?? $groupIndex,
                    ]);
                    self::fillTitles($group, $groupDef);
                    $group->save();
                    $group->setRelation('options', collect());
                    $existingGroups->push($group);
                    $created['groups_created']++;
                }

                $existingOptions = $group->options;
                foreach ($groupDef['options'] ?? [] as $optionIndex => $optionDef) {
                    $exists = $existingOptions->contains(
                        fn ($o) => self::greekTitle($o) === $optionDef['title_el']
                            || ($optionDef['title_el'] === null
                                && self::titleIn($o, 'en') === $optionDef['title_en'])
                    );
                    if ($exists) {
                        continue;
                    }
                    $option = new ProductOption([
                        'product_option_group_id' => $group->id,
                        'price_delta' => round((float) ($optionDef['price_delta'] ?? 0), 2),
                        'is_default' => $optionDef['is_default'] ?? false,
                        'active' => $optionDef['active'] ?? true,
                        'sort_order' => $optionDef['sort_order'] ?? $optionIndex,
                    ]);
                    self::fillTitles($option, $optionDef);
                    $option->save();
                    $existingOptions->push($option);
                    $created['options_created']++;
                }
            }
        });

        return $created;
    }

    /**
     * Επικύρωση των inline custom ομάδων από τη φόρμα δημιουργίας.
     * Κενές γραμμές αγνοούνται· ομάδα/επιλογή με δεδομένα θέλει τίτλο
     * σε τουλάχιστον μία γλώσσα. Επιστρέφει καθαρό ορισμό.
     */
    public static function validateCustomGroups(array $input): array
    {
        $data = Validator::make(['custom_groups' => $input], [
            'custom_groups' => 'nullable|array|max:20',
            'custom_groups.*.title_el' => 'nullable|string|max:255',
            'custom_groups.*.title_en' => 'nullable|string|max:255',
            'custom_groups.*.selection_type' => ['nullable', Rule::in([
                ProductOptionGroup::TYPE_SINGLE, ProductOptionGroup::TYPE_MULTIPLE,
            ])],
            'custom_groups.*.is_required' => 'nullable|boolean',
            'custom_groups.*.min_select' => 'nullable|integer|min:0|max:50',
            'custom_groups.*.max_select' => 'nullable|integer|min:1|max:50',
            'custom_groups.*.options' => 'nullable|array|max:50',
            'custom_groups.*.options.*.title_el' => 'nullable|string|max:255',
            'custom_groups.*.options.*.title_en' => 'nullable|string|max:255',
            'custom_groups.*.options.*.price_delta' => 'nullable|numeric|min:-10000|max:10000',
            'custom_groups.*.options.*.is_default' => 'nullable|boolean',
        ])->validate();

        $groups = [];
        foreach ($data['custom_groups'] ?? [] as $groupIndex => $group) {
            $options = [];
            foreach ($group['options'] ?? [] as $option) {
                $titleEl = self::clean($option['title_el'] ?? null);
                $titleEn = self::clean($option['title_en'] ?? null);
                if ($titleEl === null && $titleEn === null) {
                    continue;
                }
                $options[] = [
                    'title_el' => $titleEl,
                    'title_en' => $titleEn,
                    'price_delta' => round((float) ($option['price_delta'] ?? 0), 2),
                    'is_default' => !empty($option['is_default']),
                    'active' => true,
                    'sort_order' => count($options),
                ];
            }

            $titleEl = self::clean($group['title_el'] ?? null);
            $titleEn = self::clean($group['title_en'] ?? null);
            if ($titleEl === null && $titleEn === null) {
                if ($options) {
                    throw ValidationException::withMessages([
                        'custom_groups' => __('product_options.custom_group_title_required'),
                    ]);
                }
                continue;
            }

            $type = $group['selection_type'] ?? ProductOptionGroup::TYPE_MULTIPLE;
            $required = !empty($group['is_required']);
            $min = (int) ($group['min_select'] ?? 0);
            if ($required) {
                $min = max($min, 1);
            }
            $max = isset($group['max_select']) && $group['max_select'] !== ''
                ? (int) $group['max_select'] : null;
            if ($type === ProductOptionGroup::TYPE_SINGLE) {
                $max = 1;
                $min = min($min, 1);
            }
            if ($max !== null && $min > $max) {
                throw ValidationException::withMessages([
                    'custom_groups' => __('product_options.min_gt_max'),
                ]);
            }

            $groups[] = [
                'title_el' => $titleEl,
                'title_en' => $titleEn,
                'selection_type' => $type,
                'is_required' => $required,
                'min_select' => $min,
                'max_select' => $max,
                'active' => true,
                'sort_order' => $groupIndex,
                'options' => $options,
            ];
        }

        return $groups;
    }

    /**
     * Επικύρωση πριν τη δημιουργία προϊόντος (ώστε λάθος custom ομάδα
     * να μη αφήνει μισό προϊόν) και επιστροφή καθαρών ομάδων.
     */
    public static function validateRequest(Request $request): array
    {
        $request->validate([
            'apply_category_template' => 'nullable|boolean',
        ]);
        return self::validateCustomGroups($request->input('custom_groups', []));
    }

    /**
     * Μετά τη δημιουργία προϊόντος: αντιγραφή προτύπου κατηγορίας
     * (αν επιλέχθηκε) + custom ομάδες. Καλείται από owner και admin.
     */
    public static function applyFromRequest(Product $product, Request $request, array $customGroups): void
    {
        if ($request->boolean('apply_category_template') && $product->product_type) {
            $type = ProductType::find($product->product_type);
            if ($type) {
                self::copyToProduct($product, $type);
            }
        }
        if ($customGroups) {
            self::createCustomGroups($product, $customGroups);
        }
    }

    /**
     * Δεδομένα προεπισκόπησης προτύπου ανά κατηγορία για τη σελίδα
     * δημιουργίας προϊόντος: [product_type_id => [ομάδες...]].
     * Τίτλοι στην τρέχουσα γλώσσα (fallback η άλλη).
     */
    public static function previewData($productTypes): array
    {
        $locale = app()->getLocale();
        $preview = [];
        foreach ($productTypes as $type) {
            $groups = $type->optionTemplateGroups ?? collect();
            $preview[(int) $type->id] = $groups->map(fn ($group) => [
                'title' => self::titleIn($group, $locale),
                'selection_type' => $group->selection_type,
                'is_required' => (bool) $group->is_required,
                'min_select' => $group->effectiveMin(),
                'max_select' => $group->effectiveMax(),
                'options' => $group->options->map(fn ($option) => [
                    'title' => self::titleIn($option, $locale),
                    'price_delta' => round((float) $option->price_delta, 2),
                ])->all(),
            ])->all();
        }
        return $preview;
    }

    private static function clean($value): ?string
    {
        $value = is_string($value) ? trim($value) : null;
        return $value !== null && $value !== '' ? $value : null;
    }

    private static function greekTitle($model): ?string
    {
        return $model->translate('el', false)?->title;
    }

    // Τίτλος σε συγκεκριμένη γλώσσα χωρίς fallback Astrotomic· μόνο αν
    // λείπει εντελώς μπαίνει η άλλη γλώσσα, για να μη μείνει κενό.
    private static function titleIn($model, string $locale): ?string
    {
        $other = $locale === 'el' ? 'en' : 'el';
        return $model->translate($locale, false)?->title
            ?: $model->translate($other, false)?->title;
    }

    private static function fillTitles($model, array $def): void
    {
        foreach (['el', 'en'] as $locale) {
            if (!empty($def['title_' . $locale])) {
                $model->translateOrNew($locale)->title = $def['title_' . $locale];
            }
        }
    }
}
