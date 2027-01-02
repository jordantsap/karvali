{{-- Always visible, even when filter fields are hidden. --}}
<div class="col-xs-12" data-filter-chips style="margin-bottom:4px"></div>
<div class="col-xs-12">
  <span data-filter-loading class="text-muted" style="display:none">{{ __('panel.filter_loading') }}</span>
  <span data-filter-status class="sr-only" role="status" aria-live="polite"></span>
  <div data-filter-error class="alert alert-warning" style="display:none;margin:8px 0">
    {{ __('panel.filter_error') }}
    <button type="button" class="btn btn-xs btn-default" data-filter-retry>{{ __('panel.filter_retry') }}</button>
  </div>
</div>
