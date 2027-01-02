{{-- Livewire group fields. $prefix = groupForms.{id} or newGroup. --}}
<div class="row">
    <div class="col-xs-3 form-group">
        <label>{{ __('product_options.group_title_el') }}</label>
        <input type="text" class="form-control" maxlength="255"
               wire:model.defer="{{ $prefix }}.title_el">
        @error($prefix . '.title_el')<span class="text-danger">{{ $message }}</span>@enderror
    </div>
    <div class="col-xs-3 form-group">
        <label>{{ __('product_options.group_title_en') }}</label>
        <input type="text" class="form-control" maxlength="255"
               wire:model.defer="{{ $prefix }}.title_en">
        @error($prefix . '.title_en')<span class="text-danger">{{ $message }}</span>@enderror
    </div>
    <div class="col-xs-2 form-group">
        <label>{{ __('product_options.selection_type') }}</label>
        <select class="form-control" wire:model.defer="{{ $prefix }}.selection_type">
            <option value="single">{{ __('product_options.type_single') }}</option>
            <option value="multiple">{{ __('product_options.type_multiple') }}</option>
        </select>
        @error($prefix . '.selection_type')<span class="text-danger">{{ $message }}</span>@enderror
    </div>
    <div class="col-xs-1 form-group">
        <label>{{ __('product_options.min_select') }}</label>
        <input type="number" class="form-control" min="0" max="50"
               wire:model.defer="{{ $prefix }}.min_select">
        @error($prefix . '.min_select')<span class="text-danger">{{ $message }}</span>@enderror
    </div>
    <div class="col-xs-2 form-group">
        <label>{{ __('product_options.max_select') }}</label>
        <input type="number" class="form-control" min="1" max="50"
               wire:model.defer="{{ $prefix }}.max_select">
        @error($prefix . '.max_select')<span class="text-danger">{{ $message }}</span>@enderror
    </div>
    <div class="col-xs-1 form-group">
        <label>{{ __('product_options.sort_order') }}</label>
        <input type="number" class="form-control"
               wire:model.defer="{{ $prefix }}.sort_order">
        @error($prefix . '.sort_order')<span class="text-danger">{{ $message }}</span>@enderror
    </div>
</div>
<div class="row">
    <div class="col-xs-3 form-group">
        <label><input type="checkbox" wire:model.defer="{{ $prefix }}.is_required">
            {{ __('product_options.is_required') }}</label>
    </div>
    <div class="col-xs-3 form-group">
        <label><input type="checkbox" wire:model.defer="{{ $prefix }}.active">
            {{ __('product_options.active') }}</label>
    </div>
</div>
