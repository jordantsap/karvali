{{-- Πεδία ομάδας επιλογών. $group = υπάρχουσα ομάδα ή null για νέα. --}}
<div class="row">
    <div class="col-xs-3 form-group">
        <label>{{ __('product_options.group_title_el') }}</label>
        <input type="text" name="title_el" class="form-control" maxlength="255"
               value="{{ old('title_el', $group?->translate('el')?->title) }}">
    </div>
    <div class="col-xs-3 form-group">
        <label>{{ __('product_options.group_title_en') }}</label>
        <input type="text" name="title_en" class="form-control" maxlength="255"
               value="{{ old('title_en', $group?->translate('en')?->title) }}">
    </div>
    <div class="col-xs-2 form-group">
        <label>{{ __('product_options.selection_type') }}</label>
        <select name="selection_type" class="form-control">
            <option value="single" @selected(old('selection_type', $group?->selection_type) === 'single')>
                {{ __('product_options.type_single') }}</option>
            <option value="multiple" @selected(old('selection_type', $group?->selection_type ?? 'multiple') === 'multiple')>
                {{ __('product_options.type_multiple') }}</option>
        </select>
    </div>
    <div class="col-xs-1 form-group">
        <label>{{ __('product_options.min_select') }}</label>
        <input type="number" name="min_select" class="form-control" min="0" max="50"
               value="{{ old('min_select', $group?->min_select ?? 0) }}">
    </div>
    <div class="col-xs-2 form-group">
        <label>{{ __('product_options.max_select') }}</label>
        <input type="number" name="max_select" class="form-control" min="1" max="50"
               value="{{ old('max_select', $group?->max_select) }}">
    </div>
    <div class="col-xs-1 form-group">
        <label>{{ __('product_options.sort_order') }}</label>
        <input type="number" name="sort_order" class="form-control"
               value="{{ old('sort_order', $group?->sort_order ?? 0) }}">
    </div>
</div>
<div class="row">
    <div class="col-xs-3 form-group">
        <input type="hidden" name="is_required" value="0">
        <label><input type="checkbox" name="is_required" value="1"
            @checked(old('is_required', $group?->is_required))>
            {{ __('product_options.is_required') }}</label>
    </div>
    <div class="col-xs-3 form-group">
        <input type="hidden" name="active" value="0">
        <label><input type="checkbox" name="active" value="1"
            @checked(old('active', $group?->active ?? true))>
            {{ __('product_options.active') }}</label>
    </div>
</div>
