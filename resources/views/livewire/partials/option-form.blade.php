{{-- Livewire option fields. $prefix = optionForms.{id} or newOptions.{groupId}. --}}
<div class="form-group">
    <label>{{ __('product_options.option_title_el') }}</label>
    <input type="text" class="form-control" maxlength="255"
           wire:model.defer="{{ $prefix }}.title_el">
    @error($prefix . '.title_el')<span class="text-danger">{{ $message }}</span>@enderror
</div>
<div class="form-group">
    <label>{{ __('product_options.option_title_en') }}</label>
    <input type="text" class="form-control" maxlength="255"
           wire:model.defer="{{ $prefix }}.title_en">
    @error($prefix . '.title_en')<span class="text-danger">{{ $message }}</span>@enderror
</div>
<div class="form-group">
    <label>{{ __('product_options.price_delta') }}</label>
    <input type="number" class="form-control" step="0.01"
           wire:model.defer="{{ $prefix }}.price_delta">
    @error($prefix . '.price_delta')<span class="text-danger">{{ $message }}</span>@enderror
</div>
<div class="form-group">
    <label>{{ __('product_options.sort_order') }}</label>
    <input type="number" class="form-control" style="width:70px"
           wire:model.defer="{{ $prefix }}.sort_order">
    @error($prefix . '.sort_order')<span class="text-danger">{{ $message }}</span>@enderror
</div>
<label><input type="checkbox" wire:model.defer="{{ $prefix }}.is_default">
    {{ __('product_options.is_default') }}</label>
<label><input type="checkbox" wire:model.defer="{{ $prefix }}.active">
    {{ __('product_options.active') }}</label>
