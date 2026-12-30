<form method="GET" action="{{ $action }}" class="form-inline" style="margin-bottom:15px">
  <select name="status" class="form-control" style="margin-right:8px">
    <option value="">{{ __('panel.all_statuses') }}</option>
    @foreach(\App\Models\Order::STATUSES as $st)
      <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $st }}</option>
    @endforeach
  </select>
  <label>{{ __('panel.from_date') }} <input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}"></label>
  <label>{{ __('panel.to_date') }} <input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}"></label>
  <input type="text" name="search" class="form-control" placeholder="{{ __('panel.search_buyer') }}" value="{{ $filters['search'] ?? '' }}">
  <button class="btn btn-primary">{{ __('panel.filter') }}</button>
  <a href="{{ $action }}" class="btn btn-default">{{ __('panel.clear_filters') }}</a>
</form>
