{{-- Πεδία μίας επιλογής. $option = υπάρχουσα επιλογή ή null για νέα. --}}
<div class="form-group">
    <label>{{ __('product_options.option_title_el') }}</label>
    <input type="text" name="title_el" class="form-control" maxlength="255"
           value="{{ $option?->translate('el')?->title }}">
</div>
<div class="form-group">
    <label>{{ __('product_options.option_title_en') }}</label>
    <input type="text" name="title_en" class="form-control" maxlength="255"
           value="{{ $option?->translate('en')?->title }}">
</div>
<div class="form-group">
    <label>{{ __('product_options.price_delta') }}</label>
    <input type="number" name="price_delta" class="form-control" step="0.01"
           value="{{ $option ? number_format($option->price_delta, 2, '.', '') : '0.00' }}">
</div>
<div class="form-group">
    <label>{{ __('product_options.sort_order') }}</label>
    <input type="number" name="sort_order" class="form-control" style="width:70px"
           value="{{ $option?->sort_order ?? 0 }}">
</div>
<input type="hidden" name="is_default" value="0">
<label><input type="checkbox" name="is_default" value="1" @checked($option?->is_default)>
    {{ __('product_options.is_default') }}</label>
<input type="hidden" name="active" value="0">
<label><input type="checkbox" name="active" value="1" @checked($option?->active ?? true)>
    {{ __('product_options.active') }}</label>
