@if(!empty($filterFields))
<form method="GET" action="{{ $filterAction ?? url()->current() }}" class="row karvali-filter-form" data-karvali-filter-form data-filter-found-label="{{ __('panel.filter_found') }}" data-filter-remove-label="{{ __('panel.filter_remove') }}" style="margin-bottom:12px">
  @php $filterFieldsId = 'karvali-filter-fields-' . substr(md5(($filterAction ?? url()->current()) . request()->path()), 0, 10); @endphp
  @include('partials.filter-toggle', ['filterFieldsId' => $filterFieldsId, 'filterClearUrl' => ($filterAction ?? url()->current())])
  <div class="col-xs-12" id="{{ $filterFieldsId }}" data-filter-fields><div class="row">
  @foreach($filterFields as $field)
    <div class="col-xs-6 col-sm-4 col-md-3" style="margin-bottom:8px">
      <label style="display:block;font-weight:normal">{{ __($field['label']) }}
      @if($field['type'] === 'select')
        <select name="{{ $field['name'] }}" class="form-control">
          <option value="">{{ __('panel.filter_all') }}</option>
          @foreach($field['options'] as $value => $label)
            <option value="{{ $value }}" @selected((string) ($filters[$field['name']] ?? '') === (string) $value)>{{ $label }}</option>
          @endforeach
        </select>
      @elseif($field['type'] === 'date')
        <input type="date" name="{{ $field['name'] }}" class="form-control" value="{{ $filters[$field['name']] ?? '' }}">
      @else
        <input type="search" name="{{ $field['name'] }}" class="form-control" value="{{ $filters[$field['name']] ?? '' }}" placeholder="{{ __('panel.filter_search') }}">
      @endif
      </label>
    </div>
  @endforeach
  @include('partials.filter-ux')
  <div class="col-xs-12" data-filter-actions style="margin-bottom:4px">
    <button class="btn btn-primary btn-sm">{{ __('panel.filter') }}</button>
  </div>
  </div></div>
  @include('partials.filter-status')
</form>
@endif
