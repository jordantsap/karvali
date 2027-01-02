<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttributeRequest extends FormRequest
{
    public function authorize()
    {
        $user = $this->user();
        return (bool) ($user && $user->hasAnyRole([
            'Super-Admin', 'Admin', 'Company/Products Owner',
        ]));
    }

    protected function failedAuthorization()
    {
        abort(403, __('panel.owner_item_forbidden'));
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if (!$this->filled('product_type') && $this->filled('product_type_id')) {
            $merge['product_type'] = $this->input('product_type_id');
        }
        if (!$this->filled('attribute_type') && $this->filled('attribute_type_id')) {
            $merge['attribute_type'] = $this->input('attribute_type_id');
        }
        foreach (['product_type', 'attribute_type'] as $field) {
            $value = $merge[$field] ?? $this->input($field);
            if (is_string($value)) {
                // Παλιές φόρμες έστελναν "id old"· κράτα μόνο το πρώτο id.
                $merge[$field] = trim(explode(' ', trim($value))[0]);
            }
        }
        foreach (['el', 'en'] as $locale) {
            $values = $this->input($locale);
            if (is_array($values) && array_key_exists('title', $values)) {
                $values['title'] = is_string($values['title'])
                    ? trim($values['title']) : $values['title'];
                $merge[$locale] = $values;
            }
        }
        if ($merge) {
            $this->merge($merge);
        }
    }

    public function rules()
    {
        return [
            'product_type' => 'required|integer|exists:product_types,id',
            'attribute_type' => 'required|integer|exists:attribute_types,id',
            'el.title' => 'required|string|max:255',
            'en.title' => 'nullable|string|max:255',
        ];
    }

    public function messages()
    {
        return [
            'product_type.required' => __('efood.validation_attribute_product_type_required'),
            'product_type.exists' => __('efood.validation_attribute_product_type_required'),
            'attribute_type.required' => __('efood.validation_attribute_type_required'),
            'attribute_type.exists' => __('efood.validation_attribute_type_required'),
            'el.title.required' => __('efood.validation_attribute_title_el_required'),
        ];
    }
}
