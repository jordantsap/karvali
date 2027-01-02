{{-- Sort + page size + active chips/status for dashboard filter forms. --}}
@php
  $uxSortOptions = $sortOptions ?? \App\Services\DashboardFilters::sortOptions();
  $uxPerPageDefault = $filterPerPageDefault ?? 20;
  $uxPerPage = \App\Services\DashboardFilters::perPage($uxPerPageDefault);
@endphp
<div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px">
  <label style="display:block;font-weight:normal">{{ __('panel.filter_sort') }}
    <select name="sort" class="form-control">
      <option value="">{{ __('panel.sort_default') }}</option>
      @foreach($uxSortOptions as $value => $label)
        <option value="{{ $value }}" @selected(request('sort') === $value)>{{ $label }}</option>
      @endforeach
    </select>
  </label>
</div>
<div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px">
  <label style="display:block;font-weight:normal">{{ __('panel.filter_per_page') }}
    <select name="per_page" class="form-control">
      @foreach([10, 20, 50] as $size)
        <option value="{{ $size }}" @selected($uxPerPage === $size)>{{ $size }}</option>
      @endforeach
      @if(!in_array($uxPerPage, [10, 20, 50], true))
        <option value="{{ $uxPerPage }}" selected>{{ $uxPerPage }}</option>
      @endif
    </select>
  </label>
</div>
<div class="col-xs-12" data-filter-chips style="margin-bottom:4px"></div>
<div class="col-xs-12">
  <span data-filter-loading class="text-muted" style="display:none">{{ __('panel.filter_loading') }}</span>
  <span data-filter-status class="sr-only" role="status" aria-live="polite"></span>
  <div data-filter-error class="alert alert-warning" style="display:none;margin:8px 0">
    {{ __('panel.filter_error') }}
    <button type="button" class="btn btn-xs btn-default" data-filter-retry>{{ __('panel.filter_retry') }}</button>
  </div>
</div>
