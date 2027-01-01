<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Shared validation/save rules for product option groups/options and
 * category template groups/options. Controllers (fallback routes) and
 * Livewire managers both use this service, so rules cannot drift.
 */
class ProductOptionManagerService
{
    public function validateGroup(array $input): array
    {
        $data = Validator::make($this->normalize($input), [
            'title_el' => 'nullable|string|max:255|required_without:title_en',
            'title_en' => 'nullable|string|max:255|required_without:title_el',
            'selection_type' => ['required', Rule::in(['single', 'multiple'])],
            'is_required' => 'nullable|boolean',
            'min_select' => 'nullable|integer|min:0|max:50',
            'max_select' => 'nullable|integer|min:1|max:50',
            'active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:-1000|max:1000',
        ])->validate();

        $min = (int) ($data['min_select'] ?? 0);
        if (!empty($data['is_required'])) {
            $min = max($min, 1);
        }
        if ($data['selection_type'] === 'single') {
            // Radio: at most one selection, whatever the form sent.
            $data['max_select'] = 1;
            $min = min($min, 1);
        }
        if (!empty($data['max_select']) && $min > (int) $data['max_select']) {
            throw ValidationException::withMessages([
                'min_select' => __('product_options.min_gt_max'),
            ]);
        }
        $data['min_select'] = $min;

        return $data;
    }

    public function validateOption(array $input): array
    {
        return Validator::make($this->normalize($input), [
            'title_el' => 'nullable|string|max:255|required_without:title_en',
            'title_en' => 'nullable|string|max:255|required_without:title_el',
            // Negative is allowed (e.g. smaller size costs less).
            'price_delta' => 'nullable|numeric|min:-10000|max:10000',
            'is_default' => 'nullable|boolean',
            'active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:-1000|max:1000',
        ])->validate();
    }

    public function fillGroup(Model $group, array $data): Model
    {
        $group->fill([
            'selection_type' => $data['selection_type'],
            'is_required' => !empty($data['is_required']),
            'min_select' => $data['min_select'],
            'max_select' => $data['max_select'] ?? null,
            'active' => !isset($data['active']) || (bool) $data['active'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        $this->fillTitles($group, $data);
        $group->save();

        return $group;
    }

    public function fillOption(Model $option, array $data): Model
    {
        $option->fill([
            'price_delta' => round((float) ($data['price_delta'] ?? 0), 2),
            'is_default' => !empty($data['is_default']),
            'active' => !isset($data['active']) || (bool) $data['active'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        $this->fillTitles($option, $data);
        $option->save();

        return $option;
    }

    private function normalize(array $input): array
    {
        foreach (['title_el', 'title_en', 'max_select'] as $key) {
            if (array_key_exists($key, $input) && is_string($input[$key])) {
                $input[$key] = trim($input[$key]);
                if ($input[$key] === '') {
                    $input[$key] = null;
                }
            }
        }
        foreach (['is_required', 'active', 'is_default'] as $key) {
            if (array_key_exists($key, $input)) {
                $input[$key] = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }
        }

        return $input;
    }

    /** el/en titles; a missing language is filled by auto-translation. */
    private function fillTitles(Model $model, array $data): void
    {
        foreach (['el', 'en'] as $locale) {
            if (!empty($data['title_' . $locale])) {
                $model->translateOrNew($locale)->title = $data['title_' . $locale];
            }
        }
    }
}
