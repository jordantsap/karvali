{{-- Κοινή φόρμα χαρακτηριστικού Admin + Owner.
     $action, $method (POST|PATCH), $attribute|null, $productTypes, $attributeTypes --}}
@php($attribute = $attribute ?? null)
<form method="post" action="{{ $action }}">
    @csrf
    @if(($method ?? 'POST') !== 'POST')
        @method($method)
    @endif
    <div class="box-body">
        @if($errors->any())
            <div class="alert alert-danger"><ul>
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul></div>
        @endif
        <div class="row">
            <div class="col-sm-4 form-group{{ $errors->has('product_type') ? ' has-error' : '' }}">
                <label for="product_type">{{ __('front.product_category') }}</label>
                <select id="product_type" name="product_type" class="form-control" required>
                    <option value="">{{ __('front.select') }}</option>
                    @foreach($productTypes as $productType)
                        <option value="{{ $productType->id }}"
                            @selected((string) old('product_type', $attribute?->product_type_id) === (string) $productType->id)>
                            {{ \App\Services\TranslationFallback::value($productType, 'title') }}
                        </option>
                    @endforeach
                </select>
                @error('product_type')<strong class="text-danger">{{ $message }}</strong>@enderror
            </div>
            <div class="col-sm-4 form-group{{ $errors->has('attribute_type') ? ' has-error' : '' }}">
                <label for="attribute_type">{{ __('efood.attribute_type') }}</label>
                <select id="attribute_type" name="attribute_type" class="form-control" required>
                    <option value="">{{ __('front.select') }}</option>
                    @foreach($attributeTypes as $attributeType)
                        <option value="{{ $attributeType->id }}"
                            @selected((string) old('attribute_type', $attribute?->attribute_type_id) === (string) $attributeType->id)>
                            {{ __('efood.attribute_type_' . $attributeType->type) !== 'efood.attribute_type_' . $attributeType->type
                                ? __('efood.attribute_type_' . $attributeType->type)
                                : $attributeType->type }}
                        </option>
                    @endforeach
                </select>
                @error('attribute_type')<strong class="text-danger">{{ $message }}</strong>@enderror
            </div>
        </div>
        <div class="row">
            @foreach(['el', 'en'] as $locale)
                <div class="col-sm-4 form-group{{ $errors->has($locale . '.title') ? ' has-error' : '' }}">
                    <label for="title-{{ $locale }}" class="control-label">
                        {{ __('form.title') }} ({{ strtoupper($locale) }})
                        @if($locale === 'el') * @endif
                    </label>
                    <input id="title-{{ $locale }}" type="text" class="form-control"
                           name="{{ $locale }}[title]" maxlength="255"
                           value="{{ old($locale . '.title', $attribute?->translate($locale, false)?->title) }}"
                           @if($locale === 'el') required @endif>
                    @error($locale . '.title')<strong class="text-danger">{{ $message }}</strong>@enderror
                </div>
            @endforeach
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">{{ __('front.submit') }}</button>
            <a class="btn btn-default" href="javascript:history.back()">{{ __('panel.go_back') }}</a>
        </div>
    </div>
</form>
