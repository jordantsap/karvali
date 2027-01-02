<form method="GET" action="{{ $action }}" class="row karvali-filter-form" data-karvali-filter-form data-filter-found-label="{{ __('panel.filter_found') }}" data-filter-remove-label="{{ __('panel.filter_remove') }}" style="margin-bottom:12px">
  @php $filterFieldsId = 'karvali-filter-fields-' . substr(md5($action . request()->path()), 0, 10); @endphp
  @include('partials.filter-toggle', ['filterFieldsId' => $filterFieldsId, 'filterClearUrl' => $action])
  <div class="col-xs-12" id="{{ $filterFieldsId }}" data-filter-fields><div class="row">
  <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('panel.status') }}
  <select name="status" class="form-control"><option value="">{{ __('panel.filter_all') }}</option>
    @foreach(['Pending','Confirmed','Rejected','CanceledByAdmin','CanceledByUser'] as $st)<option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ \App\Services\StatusLabels::bookingStatus($st) }}</option>@endforeach
  </select></label></div>
  <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('panel.payment_status') }}
  <select name="payment_status" class="form-control"><option value="">{{ __('panel.filter_all') }}</option>
    @foreach(['unpaid','deposit_paid','paid'] as $st)<option value="{{ $st }}" @selected(($filters['payment_status'] ?? '') === $st)>{{ \App\Services\StatusLabels::paymentStatus($st) }}</option>@endforeach
  </select></label></div>
  <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('panel.payment_method') }}
  <select name="payment_method" class="form-control"><option value="">{{ __('panel.filter_all') }}</option>
    @foreach(['cash_on_arrival','bank_transfer','deposit_transfer'] as $st)<option value="{{ $st }}" @selected(($filters['payment_method'] ?? '') === $st)>{{ \App\Services\StatusLabels::paymentMethod($st) }}</option>@endforeach
  </select></label></div>
  <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('front.check_in') }} <input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}"></label></div>
  <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('front.check_out') }} <input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}"></label></div>
  <div class="col-xs-12 col-sm-8 col-md-6" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('panel.filter_search') }} <input type="search" name="search" class="form-control" placeholder="{{ __('panel.search_guest') }}" value="{{ $filters['search'] ?? '' }}"></label></div>
  @include('partials.filter-ux', ['sortOptions' => \App\Services\DashboardFilters::sortOptions(['newest','oldest','status','price_asc','price_desc','date_asc','date_desc'])])
  <div class="col-xs-12" data-filter-actions style="margin-bottom:4px">
    <button class="btn btn-primary btn-sm">{{ __('panel.filter') }}</button>
  </div>
  </div></div>
  @include('partials.filter-status')
</form>
