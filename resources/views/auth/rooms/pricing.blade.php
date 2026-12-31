@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>{{ __('panel.room_pricing') }} <small>{{ $room->title }}</small>
      <a class="btn btn-warning" href="{{ route('owner.rooms.edit', $room) }}">{{ __('panel.edit_room') }}</a></h1>
  </section>
  <section class="content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="box"><div class="box-header"><h3 class="box-title">{{ __('front.cancellation_policy') }}</h3></div>
      <div class="box-body">
        <form method="POST" action="{{ route('owner.rooms.pricing.policy', $room) }}">
          @csrf @method('PUT')
          <div class="row">
            <div class="col-md-4 form-group"><label>{{ __('panel.min_nights') }}</label>
              <input type="number" min="1" max="365" name="min_nights" class="form-control" value="{{ old('min_nights', $room->min_nights ?? 1) }}" required></div>
            <div class="col-md-4 form-group"><label>{{ __('panel.cancellation_free_days') }}</label>
              <input type="number" min="0" max="365" name="cancellation_free_days" class="form-control" value="{{ old('cancellation_free_days', $room->cancellation_free_days ?? 0) }}" required></div>
            <div class="col-md-4 form-group"><label>{{ __('panel.cancellation_fee_percent') }}</label>
              <input type="number" min="0" max="100" step="0.01" name="cancellation_fee_percent" class="form-control" value="{{ old('cancellation_fee_percent', $room->cancellation_fee_percent ?? 0) }}" required></div>
          </div>
          <button class="btn btn-primary">{{ __('panel.save_policy') }}</button>
        </form>
      </div>
    </div>

    <div class="box"><div class="box-header"><h3 class="box-title">{{ __('panel.seasonal_prices') }}</h3></div>
      <div class="box-body">
        @foreach($room->seasonalPrices as $seasonal)
          <form method="POST" action="{{ route('owner.rooms.pricing.seasonal.update', [$room, $seasonal]) }}" class="form-inline" style="margin-bottom:8px">
            @csrf @method('PUT')
            <input type="text" name="name" class="form-control" placeholder="{{ __('panel.seasonal_name') }}" value="{{ $seasonal->name }}">
            <label>{{ __('panel.start_date') }} <input type="date" name="start_date" class="form-control" value="{{ \Carbon\Carbon::parse($seasonal->start_date)->toDateString() }}" required></label>
            <label>{{ __('panel.end_date') }} <input type="date" name="end_date" class="form-control" value="{{ \Carbon\Carbon::parse($seasonal->end_date)->toDateString() }}" required></label>
            <input type="number" min="0" step="0.01" name="price" class="form-control" value="{{ $seasonal->price }}" required> €
            <input type="hidden" name="active" value="0">
            <label><input type="checkbox" name="active" value="1" @if($seasonal->active) checked @endif> {{ __('panel.active') }}</label>
            <button class="btn btn-primary btn-sm">{{ __('panel.save') }}</button>
          </form>
          <form method="POST" action="{{ route('owner.rooms.pricing.seasonal.destroy', [$room, $seasonal]) }}" onsubmit="return confirm('{{ __('panel.delete') }}?')">
            @csrf @method('DELETE')<button class="btn btn-danger btn-xs">{{ __('panel.delete') }}</button>
          </form>
          <hr>
        @endforeach
        <h4>{{ __('panel.add_seasonal_price') }}</h4>
        <form method="POST" action="{{ route('owner.rooms.pricing.seasonal.store', $room) }}" class="form-inline">
          @csrf
          <input type="text" name="name" class="form-control" placeholder="{{ __('panel.seasonal_name') }}">
          <label>{{ __('panel.start_date') }} <input type="date" name="start_date" class="form-control" required></label>
          <label>{{ __('panel.end_date') }} <input type="date" name="end_date" class="form-control" required></label>
          <input type="number" min="0" step="0.01" name="price" class="form-control" placeholder="{{ __('front.price') }}" required> €
          <input type="hidden" name="active" value="0">
          <label><input type="checkbox" name="active" value="1" checked> {{ __('panel.active') }}</label>
          <button class="btn btn-success btn-sm">{{ __('panel.add_seasonal_price') }}</button>
        </form>
      </div>
    </div>

    <div class="box"><div class="box-header"><h3 class="box-title">{{ __('panel.room_extras') }}</h3></div>
      <div class="box-body">
        @foreach($room->extras as $extra)
          <form method="POST" action="{{ route('owner.rooms.pricing.extras.update', [$room, $extra]) }}" style="margin-bottom:8px">
            @csrf @method('PUT')
            <div class="row">
              <div class="col-md-3 form-group"><label>{{ __('panel.extra_title_el') }}</label>
                <input type="text" name="el[title]" class="form-control" value="{{ $extra->translate('el')?->title }}"></div>
              <div class="col-md-3 form-group"><label>{{ __('panel.extra_title_en') }}</label>
                <input type="text" name="en[title]" class="form-control" value="{{ $extra->translate('en')?->title }}"></div>
              <div class="col-md-2 form-group"><label>{{ __('front.price') }} €</label>
                <input type="number" min="0" step="0.01" name="price" class="form-control" value="{{ $extra->price }}" required></div>
              <div class="col-md-2 form-group"><label>{{ __('panel.charge_type') }}</label>
                <select name="charge_type" class="form-control">
                  <option value="per_night" @if($extra->charge_type === 'per_night') selected @endif>{{ __('panel.per_night') }}</option>
                  <option value="per_stay" @if($extra->charge_type === 'per_stay') selected @endif>{{ __('panel.per_stay') }}</option>
                </select></div>
              <div class="col-md-2 form-group"><label>{{ __('panel.active') }}</label><br>
                <input type="hidden" name="active" value="0">
                <input type="checkbox" name="active" value="1" @if($extra->active) checked @endif>
                <button class="btn btn-primary btn-sm">{{ __('panel.save') }}</button></div>
            </div>
            <div class="row">
              <div class="col-md-6 form-group"><label>{{ __('panel.extra_description_el') }}</label>
                <input type="text" name="el[description]" class="form-control" value="{{ $extra->translate('el')?->description }}"></div>
              <div class="col-md-6 form-group"><label>{{ __('panel.extra_description_en') }}</label>
                <input type="text" name="en[description]" class="form-control" value="{{ $extra->translate('en')?->description }}"></div>
            </div>
          </form>
          <form method="POST" action="{{ route('owner.rooms.pricing.extras.destroy', [$room, $extra]) }}" onsubmit="return confirm('{{ __('panel.delete') }}?')">
            @csrf @method('DELETE')<button class="btn btn-danger btn-xs">{{ __('panel.delete') }}</button>
          </form>
          <hr>
        @endforeach
        <h4>{{ __('panel.add_extra') }}</h4>
        <form method="POST" action="{{ route('owner.rooms.pricing.extras.store', $room) }}">
          @csrf
          <div class="row">
            <div class="col-md-3 form-group"><label>{{ __('panel.extra_title_el') }}</label>
              <input type="text" name="el[title]" class="form-control"></div>
            <div class="col-md-3 form-group"><label>{{ __('panel.extra_title_en') }}</label>
              <input type="text" name="en[title]" class="form-control"></div>
            <div class="col-md-2 form-group"><label>{{ __('front.price') }} €</label>
              <input type="number" min="0" step="0.01" name="price" class="form-control" required></div>
            <div class="col-md-2 form-group"><label>{{ __('panel.charge_type') }}</label>
              <select name="charge_type" class="form-control">
                <option value="per_night">{{ __('panel.per_night') }}</option>
                <option value="per_stay">{{ __('panel.per_stay') }}</option>
              </select></div>
            <div class="col-md-2 form-group"><label>{{ __('panel.active') }}</label><br>
              <input type="hidden" name="active" value="0">
              <input type="checkbox" name="active" value="1" checked>
              <button class="btn btn-success btn-sm">{{ __('panel.add_extra') }}</button></div>
          </div>
          <div class="row">
            <div class="col-md-6 form-group"><label>{{ __('panel.extra_description_el') }}</label>
              <input type="text" name="el[description]" class="form-control"></div>
            <div class="col-md-6 form-group"><label>{{ __('panel.extra_description_en') }}</label>
              <input type="text" name="en[description]" class="form-control"></div>
          </div>
        </form>
      </div>
    </div>
  </section>
</div>
@endsection
