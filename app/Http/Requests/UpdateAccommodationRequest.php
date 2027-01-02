<?php

namespace App\Http\Requests;

use App\Models\Accommodation;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAccommodationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        $user = $this->user();
        $accommodation = $this->route('accommodation');
        if (is_numeric($accommodation)) {
            $accommodation = Accommodation::find($accommodation);
        }
        return (bool) ($user && $accommodation
            && $user->hasRole('Accommodation/Rooms Owner')
            && (int) $accommodation->user_id === (int) $user->id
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
        return [
            //
        ];
    }
}
