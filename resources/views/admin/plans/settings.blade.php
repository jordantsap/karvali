@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
  <section class="content-header"><h1>{{ __('panel.pricing_settings') }}</h1></section>
  <section class="content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    <p class="help-block">{{ __('panel.pricing_help') }}</p>
    <form method="post" action="{{ route('admin.plan-settings.update') }}">@csrf @method('PUT')
      @foreach($plans as $plan)
      <div class="box"><div class="box-header with-border"><h3 class="box-title">{{ $plan->name }} @if($plan->badge_text)<span class="label label-warning">{{ $plan->badge_text }}</span>@endif</h3></div><div class="box-body">
        <div class="row">
        @foreach(['el','en'] as $loc)
          <div class="col-md-6">
            <div class="form-group"><label>{{ __('panel.plan_name_'.$loc) }}</label>
              <input class="form-control" name="plans[{{ $plan->id }}][translations][{{ $loc }}][name]" value="{{ old("plans.$plan->id.translations.$loc.name", $plan->translate($loc)?->name) }}"></div>
            <div class="form-group"><label>{{ __('panel.plan_slug') }} ({{ strtoupper($loc) }})</label>
              <input class="form-control" name="plans[{{ $plan->id }}][translations][{{ $loc }}][slug]" value="{{ old("plans.$plan->id.translations.$loc.slug", $plan->translate($loc)?->slug) }}"></div>
            <div class="form-group"><label>{{ __('panel.plan_status') }} ({{ strtoupper($loc) }})</label>
              <input class="form-control" name="plans[{{ $plan->id }}][translations][{{ $loc }}][status]" value="{{ old("plans.$plan->id.translations.$loc.status", $plan->translate($loc)?->status) }}"></div>
            <div class="form-group"><label>{{ __('panel.badge_text') }} ({{ strtoupper($loc) }})</label>
              <input class="form-control" name="plans[{{ $plan->id }}][translations][{{ $loc }}][badge_text]" value="{{ old("plans.$plan->id.translations.$loc.badge_text", $plan->translate($loc)?->badge_text) }}">
              <p class="help-block">{{ __('panel.help_badge_text') }}</p></div>
            <div class="form-group"><label>{{ __('panel.plan_description') }} ({{ strtoupper($loc) }})</label>
              <textarea class="form-control" rows="2" name="plans[{{ $plan->id }}][translations][{{ $loc }}][description]">{{ old("plans.$plan->id.translations.$loc.description", $plan->translate($loc)?->description) }}</textarea></div>
          </div>
        @endforeach
        </div>
        <div class="row">
        @foreach(['price'=>'help_price','yearly_price'=>'help_yearly_price','duration'=>'help_duration','yearly_duration'=>'help_yearly_duration','trial_days'=>'help_trial_days','setup_fee'=>'help_setup_fee','vat_percent'=>'help_vat','commission_products'=>'help_commission','commission_rooms'=>'help_commission','limit_shops'=>null,'limit_products'=>null,'limit_rooms'=>null,'limit_events'=>null,'featured_order'=>'help_sort_order','sort_order'=>'help_sort_order','founding_discount_percent'=>'help_founding','founding_discount_months'=>'help_founding','grace_days'=>'help_grace_days'] as $f=>$help)
        <div class="col-md-3 form-group"><label>{{ __('panel.'.$f) }}</label>
          <input type="number" step="any" min="0" class="form-control" name="plans[{{ $plan->id }}][{{ $f }}]" value="{{ old("plans.$plan->id.$f", $plan->$f) }}">
          @if($help)<p class="help-block">{{ __('panel.'.$help) }}</p>@endif</div>
        @endforeach
        <div class="col-md-3 form-group">
          <label><input type="checkbox" name="plans[{{ $plan->id }}][featured]" value="1" @checked(old("plans.$plan->id.featured", $plan->featured))> {{ __('panel.featured') }}</label><br>
          <label><input type="checkbox" name="plans[{{ $plan->id }}][is_active]" value="1" @checked(old("plans.$plan->id.is_active", $plan->is_active))> {{ __('panel.is_active') }}</label><br>
          <label><input type="checkbox" name="plans[{{ $plan->id }}][prices_include_vat]" value="1" @checked(old("plans.$plan->id.prices_include_vat", $plan->prices_include_vat))> {{ __('panel.prices_include_vat') }}</label><br>
          <label><input type="checkbox" name="plans[{{ $plan->id }}][auto_renew_available]" value="1" @checked(old("plans.$plan->id.auto_renew_available", $plan->auto_renew_available ?? true))> {{ __('panel.auto_renew_available') }}</label><br>
          <strong>{{ __('panel.payment_methods') }}</strong><br>
          @foreach(['cash','bank_transfer','deposit_transfer','card'] as $m)<label><input type="checkbox" name="plans[{{ $plan->id }}][payment_methods][]" value="{{ $m }}" @checked(in_array($m, old("plans.$plan->id.payment_methods", $plan->payment_methods ?? [])))> {{ __('panel.pay_'.$m) }}</label><br>@endforeach
        </div>
        </div>
      </div></div>
      @endforeach
      <button class="btn btn-primary">{{ __('panel.save') }}</button>
    </form>
  </section>
</div>
@endsection
