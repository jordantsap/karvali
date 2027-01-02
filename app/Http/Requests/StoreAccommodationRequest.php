<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccommodationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // Authorization πριν validation: Admin route ποτέ, Owner route
        // μόνο Accommodation/Rooms Owner.
        $user = $this->user();
        return (bool) ($user
            && $user->hasRole('Accommodation/Rooms Owner')
            && !$this->routeIs('admin.*'));
    }

    protected function failedAuthorization()
    {
        abort(403, __($this->routeIs('admin.*')
            ? 'panel.admin_owner_item_forbidden'
            : 'panel.owner_item_forbidden'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $rules = [
            'en.title' => 'required',
            'en.meta_description' => 'required',
            'en.meta_keywords'=>'required',
            'en.manager'=>'required',
            'en.description'=>'required',
            'website'=>'',
            'user_id' => [
                // The user_id should be the authenticated user's ID
                Rule::in([auth()->id()])
            ],
            'email' =>'required|email',
//            'telephone' => ['nullable', 'regex:/^(?:(?:\+|00)30|030)?\d{10}$/'],
            'facebook'=>'',
            'twitter' => '',
            'accommodation_type_id' => 'integer',
            'amenity_id' => ['array','nullable'],
            'header'=>'image|nullable',
            'logo'=>['image','nullable'],
            'image1'=>['image','nullable'],
            'image2'=>['image','nullable'],
            'image3'=>['image','nullable'],
            'imgfile.*'=>['image','sometimes'],
        ];

        foreach (config('translatable.locales') as $locale) {
            $rules[$locale . '.title'] = 'string';
            $rules[$locale . '.meta_description'] = 'string';
            $rules[$locale . '.meta_keywords'] = 'string';
            $rules[$locale . '.manager'] = 'string';
            $rules[$locale . '.description'] = 'string';
        }

        return $rules;
    }
}
