{{-- Hide/show dashboard filter fields. Chips + count stay visible when collapsed. --}}
@php
  $toggleActiveCount = \App\Services\DashboardFilters::activeCount($filters ?? []);
@endphp
<div class="col-xs-12" style="margin-bottom:8px">
  <button type="button" class="btn btn-default btn-sm" data-filter-toggle
          aria-expanded="true" aria-controls="{{ $filterFieldsId }}"
          aria-label="{{ __('panel.filters_hide') }}"
          data-filter-show-label="{{ __('panel.filters_show') }}"
          data-filter-hide-label="{{ __('panel.filters_hide') }}"
          data-filter-active-label="{{ __('panel.filters_active', ['count' => '__COUNT__']) }}"
          style="min-height:36px">
    <span class="glyphicon glyphicon-filter" aria-hidden="true"></span>
    {{ __('panel.filters') }}
    <span class="badge" data-filter-active-count @if($toggleActiveCount === 0) style="display:none" @endif>{{ $toggleActiveCount }}</span>
    <span class="sr-only" data-filter-active-text>{{ __('panel.filters_active', ['count' => $toggleActiveCount]) }}</span>
    <span class="glyphicon glyphicon-chevron-up" data-filter-chevron aria-hidden="true"></span>
  </button>
  <a href="{{ $filterClearUrl }}" class="btn btn-default btn-sm" data-filter-clear style="min-height:36px">{{ __('panel.clear_filters') }}</a>
  @isset($filterTotal)
    <span class="text-muted" data-filter-count style="margin-left:8px">{{ \App\Services\DashboardFilters::any($filters ?? []) ? __('panel.filter_found') : __('panel.total_label') }}: {{ $filterTotal }}</span>
  @endisset
</div>
