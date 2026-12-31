@extends('layouts.main')
@section('title', __('packages.title'))
@section('content')
@include('home.packages', ['plans' => $plans])
<div class="container">
  <h2 class="text-center">{{ __('packages.compare') }}</h2>
  <div class="table-responsive">
    <table class="table table-bordered table-striped">
      <thead><tr><th>{{ __('packages.package') }}</th><th>{{ __('packages.monthly_price') }}</th><th>{{ __('packages.yearly_price') }}</th><th>{{ __('packages.commission_products') }}</th><th>{{ __('packages.commission_rooms') }}</th><th>{{ __('packages.limits') }}</th><th></th></tr></thead>
      <tbody>
      @foreach($plans as $plan)
        <tr id="plan-{{ $plan->id }}">
          <td><strong>{{ $plan->name }}</strong>@if($plan->featured) <span class="label label-warning">{{ __('packages.featured') }}</span>@endif</td>
          <td>{{ number_format((float) $plan->price, 2) }}€</td>
          <td>{{ $plan->yearly_price !== null ? number_format((float) $plan->yearly_price, 2).'€' : '-' }}</td>
          <td>{{ rtrim(rtrim(number_format((float) $plan->commission_products, 2), '0'), '.') }}%</td>
          <td>{{ rtrim(rtrim(number_format((float) $plan->commission_rooms, 2), '0'), '.') }}%</td>
          <td>{{ __('packages.limit_shops', ['count' => $plan->limit_shops ?? __('packages.unlimited')]) }} · {{ __('packages.limit_products', ['count' => $plan->limit_products ?? __('packages.unlimited')]) }} · {{ __('packages.limit_rooms', ['count' => $plan->limit_rooms ?? __('packages.unlimited')]) }} · {{ __('packages.limit_events', ['count' => $plan->limit_events ?? __('packages.unlimited')]) }}</td>
          <td><a class="btn btn-primary" href="{{ route('register.member', ['membership_title' => $plan->slugEn()]) }}">{{ __('packages.register') }}</a></td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  <p class="text-center">{{ __('packages.payment_note') }}</p>
</div>
@endsection
