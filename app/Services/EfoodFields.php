<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Κοινές e-food φόρμες Admin + Owner: ίδια ονόματα πεδίων, ίδια
 * validation, ίδια αποθήκευση μεταφράσεων. Οι controllers κρατούν
 * ρόλους/ιδιοκτησία/εικόνες/redirect.
 */
class EfoodFields
{
    public const UNIT_TYPES = ['piece', 'portion', 'kg', 'litre', 'pack'];
    public const ALLERGENS = [
        'gluten', 'crustaceans', 'eggs', 'fish', 'peanuts', 'soy', 'milk',
        'nuts', 'celery', 'mustard', 'sesame', 'sulphites', 'lupin', 'molluscs',
    ];
    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    public static function productRules(bool $creating): array
    {
        $rules = [
            'company_id' => 'nullable|integer|exists:companies,id',
            'product_type' => 'nullable|integer|exists:product_types,id',
            'sku' => 'nullable|string|max:100',
            'price' => 'nullable|numeric|min:0|max:100000',
            'stock' => 'nullable|integer|min:0|max:1000000',
            'active' => 'nullable|boolean',
            'sold_out' => 'nullable|boolean',
            'menu_sort_order' => 'nullable|integer|min:-10000|max:10000',
            'preparation_minutes' => 'nullable|integer|min:0|max:1440',
            'unit_type' => ['nullable', Rule::in(self::UNIT_TYPES)],
            'weight_or_volume' => 'nullable|numeric|min:0|max:100000',
            'vat_rate' => 'nullable|numeric|min:0|max:100',
            'discount_price' => 'nullable|numeric|min:0|max:100000|lt:price',
            'discount_start' => 'nullable|date',
            'discount_end' => 'nullable|date|after_or_equal:discount_start',
            'allergens' => 'nullable|array|max:14',
            'allergens.*' => [Rule::in(self::ALLERGENS)],
            'calories' => 'nullable|integer|min:0|max:100000',
            'header' => 'nullable|image|max:5120',
            'logo' => 'nullable|image|max:5120',
            'image1' => 'nullable|image|max:5120',
            'image2' => 'nullable|image|max:5120',
            'image3' => 'nullable|image|max:5120',
            'imgfile' => 'nullable|array|max:20',
            'imgfile.*' => 'nullable|image|max:5120',
            'attributevalue' => 'nullable|array',
            'attributevalue.*' => 'nullable|string|max:255',
        ];
        foreach (['el', 'en'] as $locale) {
            $rules[$locale . '.title'] = ($creating && $locale === 'el' ? 'required_without:title' : 'nullable') . '|string|max:255';
            $rules[$locale . '.meta_description'] = 'nullable|string|max:500';
            $rules[$locale . '.meta_keywords'] = 'nullable|string|max:500';
            $rules[$locale . '.description'] = 'nullable|string|max:20000';
            $rules[$locale . '.ingredients'] = 'nullable|string|max:5000';
            // Παλιά Admin/Owner φόρμα χωρίς locale: δεκτή ως fallback.
        }
        $rules['title'] = 'nullable|string|max:255';
        $rules['description'] = 'nullable|string|max:20000';
        $rules['meta_description'] = 'nullable|string|max:500';
        $rules['meta_keywords'] = 'nullable|string|max:500';
        return $rules;
    }

    public static function fillProduct(Product $product, Request $request): void
    {
        foreach ([
            'company_id', 'product_type', 'sku', 'price', 'stock',
            'menu_sort_order', 'preparation_minutes', 'unit_type',
            'weight_or_volume', 'vat_rate', 'discount_price',
            'discount_start', 'discount_end', 'calories',
        ] as $field) {
            if ($request->exists($field)) {
                $value = $request->input($field);
                $product->{$field} = ($value === '' ? null : $value);
            }
        }
        if ($product->price === null) $product->price = 0;
        if ($product->sku === null) $product->sku = '';
        if ($product->stock === null) $product->stock = 1;
        if (!$product->unit_type) $product->unit_type = 'piece';
        if ($product->vat_rate === null) $product->vat_rate = 24;
        if ($product->menu_sort_order === null) $product->menu_sort_order = 0;
        $product->active = $request->boolean('active');
        $product->sold_out = $request->boolean('sold_out');
        $product->allergens = array_values(array_intersect(
            self::ALLERGENS, (array) $request->input('allergens', [])
        )) ?: null;
        self::fillTranslations($product, $request, [
            'title', 'meta_description', 'meta_keywords', 'description', 'ingredients',
        ]);
    }

    public static function companyRules(bool $creating): array
    {
        $rules = [
            'company_type' => 'nullable|integer|exists:company_types,id',
            'menu_template' => ['nullable', Rule::in(ShopTypeTemplates::KEYS)],
            'active' => 'nullable|boolean',
            'orders_open' => 'nullable|boolean',
            'holiday_mode' => 'nullable|boolean',
            'delivery_enabled' => 'nullable|boolean',
            'pickup_enabled' => 'nullable|boolean',
            'address' => 'nullable|string|max:255',
            'area' => 'nullable|string|max:255',
            'postcode' => 'nullable|string|max:20',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'telephone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|string|max:255',
            'facebook' => 'nullable|string|max:255',
            'twitter' => 'nullable|string|max:255',
            'opening_hours' => 'nullable|array',
            'closed_days' => 'nullable|array|max:7',
            'closed_days.*' => [Rule::in(self::DAYS)],
            'delivery_fee' => 'nullable|numeric|min:0|max:10000',
            'free_delivery_threshold' => 'nullable|numeric|min:0|max:100000',
            'minimum_order' => 'nullable|numeric|min:0|max:100000',
            'delivery_minutes' => 'nullable|integer|min:0|max:1440',
            'preparation_minutes' => 'nullable|integer|min:0|max:1440',
            'iban' => ['nullable', 'string', 'max:34', function ($attribute, $value, $fail) {
                if ($value !== null && $value !== '' && !self::validIban($value)) {
                    $fail(__('panel.invalid_iban'));
                }
            }],
            'beneficiary' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'payment_cash' => 'nullable|boolean',
            'payment_card' => 'nullable|boolean',
            'payment_pos' => 'nullable|boolean',
            'payment_bank_transfer' => 'nullable|boolean',
            'header' => 'nullable|image|max:5120',
            'logo' => 'nullable|image|max:5120',
            'image1' => 'nullable|image|max:5120',
            'image2' => 'nullable|image|max:5120',
            'image3' => 'nullable|image|max:5120',
            'imgfile' => 'nullable|array|max:20',
            'imgfile.*' => 'nullable|image|max:5120',
            // Παλιά πεδία: δεκτά, δεν διαγράφονται δεδομένα.
            'delivery' => 'nullable|string|max:50',
            'creditcard' => 'nullable|array',
            'days' => 'nullable|array',
        ];
        foreach (self::DAYS as $day) {
            $rules['opening_hours.' . $day . '.open'] = 'nullable|boolean';
            $rules['opening_hours.' . $day . '.from'] = 'nullable|date_format:H:i';
            $rules['opening_hours.' . $day . '.to'] = 'nullable|date_format:H:i';
        }
        foreach (['el', 'en'] as $locale) {
            $rules[$locale . '.title'] = ($creating && $locale === 'el' ? 'required_without:title' : 'nullable') . '|string|max:255';
            $rules[$locale . '.manager'] = 'nullable|string|max:255';
            $rules[$locale . '.meta_description'] = 'nullable|string|max:500';
            $rules[$locale . '.meta_keywords'] = 'nullable|string|max:500';
            $rules[$locale . '.description'] = 'nullable|string|max:20000';
        }
        $rules['title'] = 'nullable|string|max:255';
        $rules['manager'] = 'nullable|string|max:255';
        $rules['description'] = 'nullable|string|max:20000';
        $rules['meta_description'] = 'nullable|string|max:500';
        $rules['meta_keywords'] = 'nullable|string|max:500';
        return $rules;
    }

    public static function fillCompany(Company $company, Request $request): void
    {
        foreach ([
            'company_type', 'menu_template', 'address', 'area', 'postcode',
            'latitude', 'longitude', 'telephone', 'email', 'website',
            'facebook', 'twitter', 'delivery_fee', 'free_delivery_threshold',
            'minimum_order', 'delivery_minutes', 'preparation_minutes',
            'beneficiary', 'bank_name',
        ] as $field) {
            if ($request->exists($field)) {
                $value = $request->input($field);
                $company->{$field} = ($value === '' ? null : $value);
            }
        }
        if ($request->exists('iban')) {
            $iban = strtoupper(preg_replace('/\s+/', '', (string) $request->input('iban')));
            $company->iban = $iban !== '' ? $iban : null;
        }
        foreach ([
            'active', 'orders_open', 'holiday_mode', 'delivery_enabled',
            'pickup_enabled', 'payment_cash', 'payment_card', 'payment_pos',
            'payment_bank_transfer',
        ] as $field) {
            // Checkbox που λείπει σε μερική φόρμα (π.χ. pro-orders) δεν
            // μηδενίζει ρύθμιση, εκτός αν η φόρμα δηλώνει efood_form=1.
            if ($request->boolean('efood_form') || $request->exists($field)) {
                $company->{$field} = $request->boolean($field);
            }
        }
        if ($request->exists('opening_hours')) {
            $company->opening_hours = self::normalizeOpeningHours(
                (array) $request->input('opening_hours', [])
            );
        }
        if ($request->exists('closed_days') || $request->boolean('efood_form')) {
            $company->closed_days = array_values(array_intersect(
                self::DAYS, (array) $request->input('closed_days', [])
            )) ?: null;
        }
        // Συμβατότητα παλιών πεδίων, χωρίς διαγραφή: delivery Yes/No και
        // creditcard κείμενο ακολουθούν τις νέες σαφείς ρυθμίσεις.
        $company->delivery = $company->delivery_enabled ? 'Yes' : 'No';
        $cards = [];
        if ($company->payment_card) $cards[] = 'card';
        if ($company->payment_pos) $cards[] = 'pos';
        if ($cards || $request->boolean('efood_form')) {
            $company->creditcard = implode(',', $cards);
        }
        self::fillTranslations($company, $request, [
            'title', 'manager', 'meta_description', 'meta_keywords', 'description',
        ]);
    }

    public static function normalizeOpeningHours(array $input): ?array
    {
        $hours = [];
        foreach (self::DAYS as $day) {
            $row = is_array($input[$day] ?? null) ? $input[$day] : [];
            $open = !empty($row['open']);
            $hours[$day] = [
                'open' => $open,
                'from' => $open ? ($row['from'] ?? null) : null,
                'to' => $open ? ($row['to'] ?? null) : null,
            ];
        }
        return $hours;
    }

    public static function validIban(?string $iban): bool
    {
        $iban = strtoupper(preg_replace('/\s+/', '', (string) $iban));
        if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) {
            return false;
        }
        $rearranged = substr($iban, 4) . substr($iban, 0, 4);
        $numeric = '';
        foreach (str_split($rearranged) as $char) {
            $numeric .= ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
        }
        $remainder = 0;
        foreach (str_split($numeric, 7) as $chunk) {
            $remainder = (int) (($remainder . $chunk)) % 97;
        }
        return $remainder === 1;
    }

    private static function fillTranslations($model, Request $request, array $fields): void
    {
        foreach (['el', 'en'] as $locale) {
            $values = is_array($request->input($locale)) ? $request->input($locale) : [];
            $hasValues = collect($values)->only($fields)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
            $existing = $model->translate($locale, false);
            if (!$hasValues && !$existing && !($locale === 'el' && $request->filled('title'))) {
                continue;
            }
            $translation = $model->translateOrNew($locale);
            foreach ($fields as $field) {
                if (array_key_exists($field, $values)) {
                    $translation->{$field} = $values[$field] ?: null;
                } elseif ($locale === 'el' && $request->filled($field)) {
                    $translation->{$field} = $request->input($field);
                }
            }
            foreach (['meta_description', 'meta_keywords', 'manager'] as $field) {
                if (in_array($field, $fields, true) && $translation->getAttribute($field) === null) {
                    $translation->{$field} = '';
                }
            }
            if ($translation->title) {
                $translation->slug = Str::slug($translation->title);
            }
        }
    }
}
