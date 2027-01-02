{{-- Κοινή e-food φόρμα καταστήματος Admin + Owner, υπάρχον dashboard design.
     $company: Company|null --}}
@php($company = $company ?? null)
@php($val = fn ($field, $default = null) => old($field, $company?->{$field} ?? $default))
@php($tval = fn ($locale, $field) => old($locale . '.' . $field, $company?->translate($locale, false)?->{$field}))
@php($hours = old('opening_hours', $company?->opening_hours ?? []))
<input type="hidden" name="efood_form" value="1">
@if($errors->any())
    <div class="alert alert-danger"><ul>
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul></div>
@endif

<div class="box">
    <div class="box-header with-border"><h3 class="box-title">{{ __('efood.basic') }}</h3></div>
    <div class="box-body">
        @livewire('shop-type-field', [
            'companyType' => $val('company_type'),
            'menuTemplate' => $val('menu_template'),
        ])
        <div class="row">
            @foreach(['active', 'orders_open', 'holiday_mode'] as $field)
                <div class="col-md-4"><div class="checkbox"><label>
                    <input type="hidden" name="{{ $field }}" value="0">
                    <input type="checkbox" name="{{ $field }}" value="1"
                           @checked(old($field, $company?->{$field} ?? ($field === 'holiday_mode' ? 0 : 1)))>
                    {{ __('efood.' . $field) }}
                </label></div></div>
            @endforeach
        </div>
    </div>
</div>

<div class="box">
    <div class="box-header with-border"><h3 class="box-title">{{ __('efood.translations') }}</h3></div>
    <div class="box-body">
        @foreach(['el', 'en'] as $locale)
            <h4>{{ strtoupper($locale) }}</h4>
            <div class="row">
                <div class="col-md-6"><div class="form-group">
                    <label>{{ __('efood.title') }} {{ strtoupper($locale) }}</label>
                    <input name="{{ $locale }}[title]" class="form-control" maxlength="255" value="{{ $tval($locale, 'title') }}" @if($locale === 'el' && !$company) required @endif>
                </div></div>
                <div class="col-md-6"><div class="form-group">
                    <label>{{ __('efood.manager') }} {{ strtoupper($locale) }}</label>
                    <input name="{{ $locale }}[manager]" class="form-control" maxlength="255" value="{{ $tval($locale, 'manager') }}">
                </div></div>
                <div class="col-md-6"><div class="form-group">
                    <label>{{ __('efood.meta_description') }} {{ strtoupper($locale) }}</label>
                    <input name="{{ $locale }}[meta_description]" class="form-control" maxlength="500" value="{{ $tval($locale, 'meta_description') }}">
                </div></div>
                <div class="col-md-6"><div class="form-group">
                    <label>{{ __('efood.meta_keywords') }} {{ strtoupper($locale) }}</label>
                    <input name="{{ $locale }}[meta_keywords]" class="form-control" maxlength="500" value="{{ $tval($locale, 'meta_keywords') }}">
                </div></div>
            </div>
            <div class="form-group">
                <label>{{ __('efood.description') }} {{ strtoupper($locale) }}</label>
                <textarea name="{{ $locale }}[description]" class="form-control" rows="4">{{ $tval($locale, 'description') }}</textarea>
            </div>
        @endforeach
    </div>
</div>

<div class="box">
    <div class="box-header with-border"><h3 class="box-title">{{ __('efood.contact_address') }}</h3></div>
    <div class="box-body"><div class="row">
        @foreach(['address', 'area', 'postcode', 'latitude', 'longitude', 'telephone', 'email', 'website', 'facebook', 'twitter'] as $field)
            <div class="col-md-4"><div class="form-group">
                <label for="{{ $field }}">{{ __('efood.' . $field) }}</label>
                <input id="{{ $field }}" name="{{ $field }}" class="form-control"
                       type="{{ $field === 'email' ? 'email' : (in_array($field, ['latitude', 'longitude']) ? 'number' : 'text') }}"
                       @if(in_array($field, ['latitude', 'longitude'])) step="0.0000001" @endif
                       value="{{ $val($field) }}">
            </div></div>
        @endforeach
    </div></div>
</div>

<div class="box">
    <div class="box-header with-border"><h3 class="box-title">{{ __('efood.opening_delivery') }}</h3></div>
    <div class="box-body">
        <h4>{{ __('efood.opening_hours') }}</h4>
        @foreach(\App\Services\EfoodFields::DAYS as $day)
            <div class="row">
                <div class="col-md-3"><div class="checkbox"><label>
                    <input type="hidden" name="opening_hours[{{ $day }}][open]" value="0">
                    <input type="checkbox" name="opening_hours[{{ $day }}][open]" value="1"
                           @checked(old('opening_hours.' . $day . '.open', $hours[$day]['open'] ?? 0))>
                    {{ __('efood.day_' . $day) }} — {{ __('efood.open') }}
                </label></div></div>
                <div class="col-md-3"><div class="form-group">
                    <label>{{ __('efood.from') }}</label>
                    <input type="time" class="form-control" name="opening_hours[{{ $day }}][from]"
                           value="{{ old('opening_hours.' . $day . '.from', $hours[$day]['from'] ?? null) }}">
                </div></div>
                <div class="col-md-3"><div class="form-group">
                    <label>{{ __('efood.to') }}</label>
                    <input type="time" class="form-control" name="opening_hours[{{ $day }}][to]"
                           value="{{ old('opening_hours.' . $day . '.to', $hours[$day]['to'] ?? null) }}">
                </div></div>
                <div class="col-md-3"><div class="checkbox"><label>
                    <input type="checkbox" name="closed_days[]" value="{{ $day }}"
                           @checked(in_array($day, old('closed_days', $company?->closed_days ?? []), true))>
                    {{ __('efood.closed_days') }}
                </label></div></div>
            </div>
        @endforeach
        <div class="row">
            @foreach(['delivery_enabled', 'pickup_enabled'] as $field)
                <div class="col-md-3"><div class="checkbox"><label>
                    <input type="hidden" name="{{ $field }}" value="0">
                    <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $company?->{$field} ?? 1))>
                    {{ __('efood.' . $field) }}
                </label></div></div>
            @endforeach
            @foreach([
                ['delivery_fee', '0.01'], ['free_delivery_threshold', '0.01'],
                ['minimum_order', '0.01'], ['delivery_minutes', '1'], ['preparation_minutes', '1'],
            ] as [$field, $step])
                <div class="col-md-3"><div class="form-group">
                    <label for="{{ $field }}">{{ __('efood.' . $field) }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="number" step="{{ $step }}" min="0"
                           class="form-control" value="{{ $val($field, $field === 'delivery_minutes' ? 30 : ($field === 'minimum_order' ? 0 : null)) }}">
                </div></div>
            @endforeach
        </div>
        <p class="help-block">{{ __('efood.delivery_fee_help') }}</p>
    </div>
</div>

<div class="box">
    <div class="box-header with-border"><h3 class="box-title">{{ __('efood.payment_bank') }}</h3></div>
    <div class="box-body">
        <p class="help-block">{{ __('efood.bank_private_help') }}</p>
        <div class="row">
            @foreach(['iban', 'beneficiary', 'bank_name'] as $field)
                <div class="col-md-4"><div class="form-group">
                    <label for="{{ $field }}">{{ __('efood.' . $field) }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" class="form-control" autocomplete="off"
                           value="{{ $val($field) }}">
                </div></div>
            @endforeach
            @foreach(['payment_cash', 'payment_card', 'payment_pos', 'payment_bank_transfer'] as $field)
                <div class="col-md-3"><div class="checkbox"><label>
                    <input type="hidden" name="{{ $field }}" value="0">
                    <input type="checkbox" name="{{ $field }}" value="1"
                           @checked(old($field, $company?->{$field} ?? (in_array($field, ['payment_cash', 'payment_bank_transfer']) ? 1 : 0)))>
                    {{ __('efood.' . $field) }}
                </label></div></div>
            @endforeach
        </div>
    </div>
</div>

<div class="box">
    <div class="box-header with-border"><h3 class="box-title">{{ __('efood.images') }}</h3></div>
    <div class="box-body"><div class="row">
        @foreach(['header', 'logo', 'image1', 'image2', 'image3'] as $field)
            <div class="col-md-4"><div class="form-group">
                <label for="{{ $field }}">{{ __('efood.' . $field) }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="file" accept="image/*" class="form-control">
                @if($company?->{$field})<small>{{ $company->{$field} }}</small>@endif
            </div></div>
        @endforeach
        <div class="col-md-4"><div class="form-group">
            <label for="imgfile">{{ __('efood.gallery') }}</label>
            <input id="imgfile" name="imgfile[]" type="file" accept="image/*" multiple class="form-control">
        </div></div>
    </div></div>
</div>
