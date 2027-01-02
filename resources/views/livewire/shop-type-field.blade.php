<div class="row">
    <div class="col-md-6">
        <div class="form-group{{ $errors->has('company_type') ? ' has-error' : '' }}">
            <label for="company_type">{{ __('efood.shop_type') }}</label>
            <select wire:model="companyType" id="company_type" name="company_type" class="form-control">
                <option value="">{{ __('efood.select') }}</option>
                @foreach($companyTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->title }}</option>
                @endforeach
            </select>
            @error('company_type')<strong class="text-danger">{{ $message }}</strong>@enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group{{ $errors->has('menu_template') ? ' has-error' : '' }}">
            <label for="menu_template">{{ __('efood.menu_template') }}</label>
            <select wire:model="menuTemplate" id="menu_template" name="menu_template" class="form-control">
                <option value="">{{ __('efood.no_template') }}</option>
                @foreach($templates as $template)
                    <option value="{{ $template }}">{{ __('efood.template_' . $template) }}</option>
                @endforeach
            </select>
            @error('menu_template')<strong class="text-danger">{{ $message }}</strong>@enderror
        </div>
    </div>
    @if($templateGroups)
        <div class="col-md-12">
            <div class="well well-sm">
                <strong>{{ __('efood.template_preview') }}</strong>
                @foreach($templateGroups as $group)
                    <div>
                        <strong>{{ $group['title'] }}</strong>
                        <small>({{ $group['is_required'] ? __('efood.required') : __('efood.optional') }})</small><br>
                        {{ implode(', ', $group['options']) }}
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
