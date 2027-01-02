<form method="GET" action="{{ $action }}" class="row" style="margin-bottom:12px">
  <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('panel.status') }}
  <select name="status" class="form-control"><option value="">{{ __('panel.filter_all') }}</option>
    @foreach(\App\Models\Order::STATUSES as $st)<option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ \App\Services\StatusLabels::orderStatus($st) }}</option>@endforeach
  </select></label></div>
  <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('panel.payment_status') }}
  <select name="payment_status" class="form-control"><option value="">{{ __('panel.filter_all') }}</option>
    @foreach(['unpaid','deposit_paid','paid'] as $st)<option value="{{ $st }}" @selected(($filters['payment_status'] ?? '') === $st)>{{ \App\Services\StatusLabels::paymentStatus($st) }}</option>@endforeach
  </select></label></div>
  <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('panel.payment_method') }}
  <select name="payment_method" class="form-control"><option value="">{{ __('panel.filter_all') }}</option>
    @foreach(['cash','cash_on_delivery','bank_transfer','deposit_transfer'] as $st)<option value="{{ $st }}" @selected(($filters['payment_method'] ?? '') === $st)>{{ \App\Services\StatusLabels::paymentMethod($st) }}</option>@endforeach
  </select></label></div>
  <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('panel.filter_delivery') }}
  <select name="delivery_method" class="form-control"><option value="">{{ __('panel.filter_all') }}</option>
    @foreach(['pickup','shipping'] as $st)<option value="{{ $st }}" @selected(($filters['delivery_method'] ?? '') === $st)>{{ __('front.' . $st) }}</option>@endforeach
  </select></label></div>
  <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('panel.from_date') }} <input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}"></label></div>
  <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('panel.to_date') }} <input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}"></label></div>
  <div class="col-xs-12 col-sm-8 col-md-6" style="margin-bottom:8px"><label style="display:block;font-weight:normal">{{ __('panel.filter_search') }} <input type="search" name="search" class="form-control" placeholder="{{ __('panel.search_buyer') }}" value="{{ $filters['search'] ?? '' }}"></label></div>
  <div class="col-xs-12"><button class="btn btn-primary btn-sm">{{ __('panel.filter') }}</button>
  <a href="{{ $action }}" class="btn btn-default btn-sm">{{ __('panel.clear_filters') }}</a>
  @isset($filterTotal)<span class="text-muted" style="margin-left:8px">{{ \App\Services\DashboardFilters::any($filters ?? []) ? __('panel.filter_found') : __('panel.total_label') }}: {{ $filterTotal }}</span>@endisset</div>
</form>
