<?php

namespace App\Http\Requests;

use App\Models\Attribute;

class UpdateAttributeRequest extends StoreAttributeRequest
{
    public function authorize()
    {
        $attribute = $this->route('attribute');
        if (is_numeric($attribute)) {
            $attribute = Attribute::find($attribute);
        }
        // Πριν validation: Company Owner μόνο δικό του attribute,
        // Super-Admin/Admin όλα.
        return (bool) ($attribute && $attribute->canBeManagedBy($this->user()));
    }
}
