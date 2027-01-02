<?php
namespace App\Services;

use App\Models\Product;
use App\Models\ProductOption;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Επιλογές προϊόντος (e-food): ο πελάτης στέλνει ΜΟΝΟ ids επιλογών και
 * σχόλιο. Όλα τα υπόλοιπα (τίτλοι, price_delta, κανόνες ομάδας) ξανα-
 * διαβάζονται από τη βάση εδώ, στο καλάθι ΚΑΙ στο checkout, ώστε καμία
 * τιμή από το browser/session να μην εμπιστεύεται.
 *
 * Τιμές πάντα χωρίς ΦΠΑ· ο ΦΠΑ (config/shop.php) μπαίνει στο τέλος.
 */
class ProductOptions
{
    /**
     * Επικύρωση επιλογών για ένα προϊόν και υπολογισμός τιμής μονάδας.
     *
     * @param  array  $optionIds  ids όπως ήρθαν από πελάτη/καλάθι (ακατέργαστα)
     * @return array{option_ids: int[], options: Collection, unit_price: float,
     *               snapshot: array<int, array>}
     * @throws ValidationException αν κάποια επιλογή δεν ανήκει στο προϊόν,
     *         είναι ανενεργή, ή παραβιάζεται required/min/max ομάδας.
     */
    public static function resolve(Product $product, array $optionIds): array
    {
        $ids = collect($optionIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()->values();

        // Μόνο ενεργές ομάδες με ενεργές επιλογές αυτού του προϊόντος.
        // Χωρίς withTranslation(): αυτό φορτώνει μόνο την τρέχουσα γλώσσα
        // και το translate('el') έπεφτε σε fallback en στο snapshot.
        $groups = $product->activeOptionGroups()->get();
        $allowed = collect();
        foreach ($groups as $group) {
            foreach ($group->activeOptions as $option) {
                $option->setRelation('group', $group);
                $allowed->put((int) $option->id, $option);
            }
        }

        if ($ids->diff($allowed->keys())->isNotEmpty()) {
            throw ValidationException::withMessages([
                'options' => __('product_options.invalid_option'),
            ]);
        }

        $selected = $ids->map(fn ($id) => $allowed->get($id));
        foreach ($groups as $group) {
            $count = $selected->where('product_option_group_id', $group->id)->count();
            if ($count < $group->effectiveMin()) {
                throw ValidationException::withMessages([
                    'options' => __('product_options.group_required', [
                        'group' => $group->title, 'min' => $group->effectiveMin(),
                    ]),
                ]);
            }
            $max = $group->effectiveMax();
            if ($max !== null && $count > $max) {
                throw ValidationException::withMessages([
                    'options' => __('product_options.group_max', [
                        'group' => $group->title, 'max' => $max,
                    ]),
                ]);
            }
        }

        // Σταθερή σειρά (ομάδα, σειρά επιλογής) για snapshot και εμφάνιση.
        $selected = $selected->sortBy(fn ($o) => [
            (int) $o->group->sort_order, (int) $o->group->id,
            (int) $o->sort_order, (int) $o->id,
        ])->values();

        $unitPrice = max(0.0, round(
            $product->effectivePrice() + (float) $selected->sum('price_delta'), 2
        ));

        $snapshot = $selected->values()->map(fn ($option, $i) => [
            'product_option_group_id' => $option->group->id,
            'product_option_id' => $option->id,
            'group_title_el' => self::titleIn($option->group, 'el'),
            'group_title_en' => self::titleIn($option->group, 'en'),
            'option_title_el' => self::titleIn($option, 'el'),
            'option_title_en' => self::titleIn($option, 'en'),
            'price_delta' => round((float) $option->price_delta, 2),
            'sort_order' => $i,
        ])->all();

        return [
            'option_ids' => $selected->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'options' => $selected,
            'unit_price' => $unitPrice,
            'snapshot' => $snapshot,
        ];
    }

    // Τίτλος σε συγκεκριμένη γλώσσα ΧΩΡΙΣ fallback Astrotomic
    // (translate($locale, false)): το el παίρνει ελληνικά, το en αγγλικά.
    // Μόνο αν η γλώσσα λείπει εντελώς μπαίνει η άλλη, για να μη μείνει
    // κενό snapshot σε email/παραγγελία.
    private static function titleIn($model, string $locale): ?string
    {
        $other = $locale === 'el' ? 'en' : 'el';
        return $model->translate($locale, false)?->title
            ?: $model->translate($other, false)?->title;
    }

    /**
     * Δεδομένα εμφάνισης για γραμμή καλαθιού/checkout, από τη βάση
     * (τίτλος τρέχουσας γλώσσας + price_delta). Αν κάποια επιλογή δεν
     * ισχύει πια, επιστρέφει κενό 'options' και unit_price = βασική τιμή·
     * το checkout θα την απορρίψει με μήνυμα μέσω resolve().
     *
     * @return array{options: array<int, array{group: ?string, title: ?string, price_delta: float}>,
     *               unit_price: float, comment: ?string}
     */
    public static function cartLineDisplay(Product $product, $cartOptions): array
    {
        $ids = self::idsFromCart($cartOptions);
        $comment = self::commentFromCart($cartOptions);
        if (!$ids) {
            return ['options' => [], 'unit_price' => $product->effectivePrice(), 'comment' => $comment];
        }
        try {
            $resolved = self::resolve($product, $ids);
        } catch (ValidationException $e) {
            return ['options' => [], 'unit_price' => $product->effectivePrice(), 'comment' => $comment];
        }
        return [
            'options' => $resolved['options']->map(fn ($o) => [
                'group' => $o->group->title,
                'title' => $o->title,
                'price_delta' => round((float) $o->price_delta, 2),
            ])->all(),
            'unit_price' => $resolved['unit_price'],
            'comment' => $comment,
        ];
    }

    // ids επιλογών από τα options γραμμής καλαθιού (bumbummen99 CartItem->options).
    public static function idsFromCart($cartOptions): array
    {
        $ids = is_array($cartOptions) ? ($cartOptions['option_ids'] ?? []) : ($cartOptions->option_ids ?? []);
        return collect(is_array($ids) ? $ids : [])
            ->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->unique()->values()->all();
    }

    public static function commentFromCart($cartOptions): ?string
    {
        $comment = is_array($cartOptions) ? ($cartOptions['comment'] ?? null) : ($cartOptions->comment ?? null);
        $comment = is_string($comment) ? trim($comment) : null;
        return $comment !== null && $comment !== '' ? $comment : null;
    }

    /**
     * Τα options που μπαίνουν στη γραμμή καλαθιού. Το bumbummen99 φτιάχνει
     * rowId από id + options, οπότε ίδιο προϊόν με άλλες επιλογές/σχόλιο
     * γίνεται ξεχωριστή γραμμή, ενώ ίδια επιλογές+σχόλιο συγχωνεύονται.
     * Τα ids ταξινομούνται ώστε η σειρά κλικ να μην φτιάχνει διπλές γραμμές.
     */
    public static function cartPayload(array $optionIds, ?string $comment): array
    {
        $ids = collect($optionIds)->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)->unique()->sort()->values()->all();
        $comment = $comment !== null ? trim($comment) : null;
        return [
            'option_ids' => $ids,
            'comment' => $comment !== null && $comment !== '' ? $comment : null,
        ];
    }
}
