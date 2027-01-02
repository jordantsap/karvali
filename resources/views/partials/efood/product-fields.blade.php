{{-- Κοινή e-food φόρμα προϊόντος Admin + Owner, υπάρχον dashboard design.
     $product: Product|null, $companies: Collection, $categoryTemplates: array|null --}}
@php($product = $product ?? null)
@php($val = fn ($field, $default = null) => old($field, $product?->{$field} ?? $default))
@php($tval = fn ($locale, $field) => old($locale . '.' . $field, $product?->translate($locale, false)?->{$field}))
<input type="hidden" name="efood_form" value="1">
@if($errors->any())
    <div class="alert alert-danger"><ul>
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul></div>
@endif

<div class="box">
    <div class="box-header with-border"><h3 class="box-title">{{ __('efood.basic') }}</h3></div>
    <div class="box-body">
        <div class="row">
            <div class="col-md-4"><div class="form-group">
                <label for="company_id">{{ __('efood.company') }}</label>
                <select id="company_id" name="company_id" class="form-control">
                    <option value="">{{ __('efood.select') }}</option>
                    @foreach($companies ?? [] as $company)
                        <option value="{{ $company->id }}" @selected((string) $val('company_id') === (string) $company->id)>{{ $company->title }}</option>
                    @endforeach
                </select>
            </div></div>
            <div class="col-md-2"><div class="form-group">
                <label for="sku">{{ __('efood.sku') }}</label>
                <input id="sku" name="sku" class="form-control" maxlength="100" value="{{ $val('sku') }}">
            </div></div>
            <div class="col-md-3"><div class="checkbox"><label>
                <input type="hidden" name="active" value="0">
                <input type="checkbox" name="active" value="1" @checked(old('active', $product?->active ?? 1))> {{ __('efood.active') }}
            </label></div></div>
            <div class="col-md-3"><div class="checkbox"><label>
                <input type="hidden" name="sold_out" value="0">
                <input type="checkbox" name="sold_out" value="1" @checked(old('sold_out', $product?->sold_out ?? 0))> {{ __('efood.sold_out') }}
            </label></div></div>
        </div>
        @livewire('category-field', ['productType' => $val('product_type'), 'productId' => $product?->id])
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
                    <input name="{{ $locale }}[title]" class="form-control" maxlength="255" value="{{ $tval($locale, 'title') }}" @if($locale === 'el' && !$product) required @endif>
                </div></div>
                <div class="col-md-6"><div class="form-group">
                    <label>{{ __('efood.meta_keywords') }} {{ strtoupper($locale) }}</label>
                    <input name="{{ $locale }}[meta_keywords]" class="form-control" maxlength="500" value="{{ $tval($locale, 'meta_keywords') }}">
                </div></div>
            </div>
            <div class="form-group">
                <label>{{ __('efood.meta_description') }} {{ strtoupper($locale) }}</label>
                <input name="{{ $locale }}[meta_description]" class="form-control" maxlength="500" value="{{ $tval($locale, 'meta_description') }}">
            </div>
            <div class="form-group">
                <label>{{ __('efood.description') }} {{ strtoupper($locale) }}</label>
                <textarea name="{{ $locale }}[description]" class="form-control" rows="4">{{ $tval($locale, 'description') }}</textarea>
            </div>
            <div class="form-group">
                <label>{{ __('efood.ingredients') }} {{ strtoupper($locale) }}</label>
                <textarea name="{{ $locale }}[ingredients]" class="form-control" rows="2">{{ $tval($locale, 'ingredients') }}</textarea>
            </div>
        @endforeach
    </div>
</div>

<div class="box">
    <div class="box-header with-border"><h3 class="box-title">{{ __('efood.pricing') }}</h3></div>
    <div class="box-body"><div class="row">
        @foreach([
            ['price', 'text', null], ['stock', 'number', '1'],
            ['menu_sort_order', 'number', '1'], ['preparation_minutes', 'number', '1'],
            ['weight_or_volume', 'text', null], ['vat_rate', 'text', null],
            ['discount_price', 'text', null], ['calories', 'number', '1'],
        ] as [$field, $type, $step])
            <div class="col-md-3"><div class="form-group">
                <label for="{{ $field }}">{{ __('efood.' . $field) }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}"
                       @if($step) step="{{ $step }}" @endif
                       @if($type === 'number') min="0" @else inputmode="decimal" @endif
                       class="form-control" value="{{ $val($field, $field === 'vat_rate' ? 24 : ($field === 'stock' ? 1 : null)) }}">
            </div></div>
        @endforeach
        <div class="col-md-3"><div class="form-group">
            <label for="unit_type">{{ __('efood.unit_type') }}</label>
            <select id="unit_type" name="unit_type" class="form-control">
                @foreach(\App\Services\EfoodFields::UNIT_TYPES as $unit)
                    <option value="{{ $unit }}" @selected($val('unit_type', 'piece') === $unit)>{{ __('efood.unit_' . $unit) }}</option>
                @endforeach
            </select>
        </div></div>
        <div class="col-md-3"><div class="form-group">
            <label for="discount_start">{{ __('efood.discount_start') }}</label>
            <input id="discount_start" name="discount_start" type="datetime-local" class="form-control"
                   value="{{ old('discount_start', $product?->discount_start?->format('Y-m-d\TH:i')) }}">
        </div></div>
        <div class="col-md-3"><div class="form-group">
            <label for="discount_end">{{ __('efood.discount_end') }}</label>
            <input id="discount_end" name="discount_end" type="datetime-local" class="form-control"
                   value="{{ old('discount_end', $product?->discount_end?->format('Y-m-d\TH:i')) }}">
        </div></div>
    </div></div>
</div>

<div class="box">
    <div class="box-header with-border"><h3 class="box-title">{{ __('efood.nutrition') }}</h3></div>
    <div class="box-body"><div class="row">
        @foreach(\App\Services\EfoodFields::ALLERGENS as $allergen)
            <div class="col-md-3"><div class="checkbox"><label>
                <input type="checkbox" name="allergens[]" value="{{ $allergen }}"
                       @checked(in_array($allergen, old('allergens', $product?->allergens ?? []), true))>
                {{ __('efood.allergen_' . $allergen) }}
            </label></div></div>
        @endforeach
    </div></div>
</div>

<div class="box">
    <div class="box-header with-border"><h3 class="box-title">{{ __('efood.images') }}</h3></div>
    <div class="box-body"><div class="row">
        @foreach(['header', 'logo', 'image1', 'image2', 'image3'] as $field)
            <div class="col-md-4"><div class="form-group">
                <label for="{{ $field }}">{{ __('efood.' . $field) }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="file" accept="image/*" class="form-control">
                @if($product?->{$field})<small>{{ $product->{$field} }}</small>@endif
            </div></div>
        @endforeach
        <div class="col-md-4"><div class="form-group">
            <label for="imgfile">{{ __('efood.gallery') }}</label>
            <input id="imgfile" name="imgfile[]" type="file" accept="image/*" multiple class="form-control">
        </div></div>
    </div></div>
</div>

@if(!$product)
    @include('auth.products.partials.order-questions', ['categoryTemplates' => $categoryTemplates ?? []])
@endif
