<div class="row">
    <input type="hidden" name="attributevalue_present" value="1">
    <div class="col-md-4">
        <div class="form-group{{ $errors->has('product_type') ? ' has-error' : '' }}">
            <label for="product_type">{{ __('efood.menu_category') }}</label>
            <select wire:model="productType" id="product_type" name="product_type" class="form-control">
                <option value="">{{ __('efood.select') }}</option>
                @foreach($productTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->title }}</option>
                @endforeach
            </select>
            @error('product_type')<strong class="text-danger">{{ $message }}</strong>@enderror
        </div>
    </div>
    <div class="col-md-8">
        <div class="form-group{{ $errors->has('attributevalue') ? ' has-error' : '' }}">
            <label for="attribute">{{ __('efood.attributes') }}</label>
            <p class="help-block">{{ __('efood.attribute_help') }}</p>
            <div class="input-group">
                <select wire:model="attr" id="attribute" class="form-control" @disabled(!$productType || $attributes->isEmpty())>
                    <option value="">{{ __('efood.select') }}</option>
                    @foreach($attributes as $attribute)
                        <option value="{{ $attribute->id }}">{{ $attribute->title }}</option>
                    @endforeach
                </select>
                <span class="input-group-btn">
                    <button type="button" class="btn btn-info" wire:click.prevent="add"
                            @disabled(!$productType || $attributes->isEmpty())>
                        {{ __('efood.add_attribute') }}
                    </button>
                </span>
            </div>
            @if($productType && $attributes->isEmpty())
                <p class="help-block">
                    {{ __('efood.attribute_none') }}
                    @if($canCreateAttribute && $createAttributeUrl)
                        <a href="{{ $createAttributeUrl }}">{{ __('efood.attribute_create_new') }}</a>
                    @endif
                </p>
            @endif
            @error('attributevalue')<strong class="text-danger">{{ $message }}</strong>@enderror
        </div>
        @foreach($inputs as $value)
            @php($attribute = $attributes->where('id', $value)->first())
            @if($attribute)
                <div class="form-group">
                    <label for="attributevalue-{{ $attribute->id }}">
                        {{ $attribute->title }} — {{ __('efood.attribute_value') }}
                    </label>
                    <div class="input-group">
                        <input id="attributevalue-{{ $attribute->id }}" type="text"
                               class="form-control" maxlength="255"
                               name="attributevalue[{{ $attribute->id }}]"
                               wire:model.defer="attribute_values.{{ $attribute->id }}">
                        <span class="input-group-btn">
                            <button type="button" class="btn btn-danger"
                                    wire:click.prevent="remove({{ $attribute->id }})">
                                {{ __('efood.attribute_remove') }}
                            </button>
                        </span>
                    </div>
                    @error('attributevalue.' . $attribute->id)
                        <strong class="text-danger">{{ $message }}</strong>
                    @enderror
                </div>
            @endif
        @endforeach
        @if($templateGroups)
            <div class="well well-sm">
                <strong>{{ __('efood.category_template_preview') }}</strong>
                @foreach($templateGroups as $group)
                    <div>
                        <strong>{{ $group['title'] }}</strong>
                        <small>({{ $group['is_required'] ? __('efood.required') : __('efood.optional') }})</small><br>
                        {{ collect($group['options'])->pluck('title')->implode(', ') }}
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
