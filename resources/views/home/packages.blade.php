<section id="packages" class="bg-info">
  <div class="container-fluid">
    <div class="row-fluid">
      <h1 id="welcomehead" class="page-header text-center">{{ __('packages.title') }}</h1>
      <p class="text-center">{{ __('packages.subtitle') }}</p>
      <div class="divider"></div>
      @forelse($plans ?? [] as $plan)
      <div class="col-md-3 col-featured">
        <div class="col-header text-center">
          <h3 class="page-header">{{ $plan->name }} @if($plan->badge_text)<span class="label label-warning">{{ $plan->badge_text }}</span>@elseif($plan->featured)<span class="label label-warning">{{ __('packages.featured') }}</span>@endif</h3>
          <h4><span class="big-number">{{ number_format((float) $plan->price, 2) }}€/{{ __('packages.month') }}</span></h4>
          @if($plan->yearly_price !== null)<p>{{ number_format((float) $plan->yearly_price, 2) }}€/{{ __('packages.year') }}</p>@endif
        </div>
        <div class="col-body">@if($plan->description)<p class="text-center">{{ $plan->description }}</p>@endif
          <ul class="list-group">
            <li class="list-group-item"><i class="fas fa-calendar"></i> {{ __('packages.duration_days', ['days' => $plan->duration]) }}</li>
            <li class="list-group-item"><i class="fa fa-building"></i> {{ __('packages.limit_shops', ['count' => $plan->limit_shops ?? __('packages.unlimited')]) }}</li>
            <li class="list-group-item"><i class="fas fa-shopping-cart"></i> {{ __('packages.limit_products', ['count' => $plan->limit_products ?? __('packages.unlimited')]) }}</li>
            <li class="list-group-item"><i class="fas fa-bed"></i> {{ __('packages.limit_rooms', ['count' => $plan->limit_rooms ?? __('packages.unlimited')]) }}</li>
            <li class="list-group-item"><i class="fas fa-calendar-alt"></i> {{ __('packages.limit_events', ['count' => $plan->limit_events ?? __('packages.unlimited')]) }}</li>
            <li class="list-group-item"><i class="fas fa-euro-sign"></i> {{ __('packages.commission', ['products' => rtrim(rtrim(number_format((float) $plan->commission_products, 2), '0'), '.'), 'rooms' => rtrim(rtrim(number_format((float) $plan->commission_rooms, 2), '0'), '.')]) }}</li>
            @if($plan->trial_days)<li class="list-group-item">{{ __('packages.trial_days',['days'=>$plan->trial_days]) }}</li>@endif @if($plan->setup_fee>0)<li class="list-group-item">{{ __('packages.setup_fee',['amount'=>number_format((float)$plan->setup_fee,2)]) }}</li>@endif <li class="list-group-item">{{ __($plan->prices_include_vat?'packages.vat_included':'packages.vat_excluded',['percent'=>rtrim(rtrim(number_format((float)($plan->vat_percent??24),2),'0'),'.')]) }}</li> @if($plan->founding_discount_percent)<li class="list-group-item"><i class="fas fa-gift"></i> {{ __('packages.founding', ['percent' => $plan->founding_discount_percent, 'months' => $plan->founding_discount_months]) }}</li>@endif
          </ul>
        </div>
        <div class="col-footer text-center">
          <a href="{{ route('register.member', ['membership_title' => $plan->slugEn()]) }}" title="{{ __('packages.register_user') }}" class="btn btn-block btn-lg btn-primary">{{ __('packages.register') }}</a>
          <a href="{{ route('packages.page') }}#plan-{{ $plan->id }}" class="btn btn-info" title="{{ __('packages.more_info') }}"><i class="fas fa-info"></i> {{ __('packages.more_info') }}</a>
        </div>
      </div>
      @empty
      <p class="text-center">{{ __('packages.none') }}</p>
      @endforelse
    </div>
  </div>
</section>
