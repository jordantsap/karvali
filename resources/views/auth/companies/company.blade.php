@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
 <section class="content-header"><h1>{{ $company->title }} <small><a class="btn btn-primary" href="{{ route('owner.companies.edit',$company->id) }}">{{ __('panel.edit') }}</a></small></h1></section>
 <section class="content"><div class="box"><div class="box-body">
  <dl class="dl-horizontal">
   <dt>{{ __('efood.shop_type') }}</dt><dd>{{ $company->category?->title }}</dd>
   <dt>{{ __('efood.menu_template') }}</dt><dd>{{ $company->menu_template ? __('efood.template_'.$company->menu_template) : '—' }}</dd>
   <dt>{{ __('efood.address') }}</dt><dd>{{ $company->address }} {{ $company->area }} {{ $company->postcode }}</dd>
   <dt>{{ __('efood.telephone') }}</dt><dd>{{ $company->telephone }}</dd>
   <dt>{{ __('efood.email') }}</dt><dd>{{ $company->email }}</dd>
   <dt>{{ __('efood.orders_open') }}</dt><dd>{{ $company->orders_open ? __('notifications.yes') : __('notifications.no') }}</dd>
   <dt>{{ __('efood.delivery_enabled') }}</dt><dd>{{ $company->delivery_enabled ? __('notifications.yes') : __('notifications.no') }}</dd>
   <dt>{{ __('efood.pickup_enabled') }}</dt><dd>{{ $company->pickup_enabled ? __('notifications.yes') : __('notifications.no') }}</dd>
   <dt>{{ __('efood.minimum_order') }}</dt><dd>{{ number_format($company->minimum_order ?? 0,2) }} €</dd>
   <dt>{{ __('efood.delivery_fee') }}</dt><dd>{{ number_format($company->delivery_fee ?? config('shop.shipping_cost'),2) }} €</dd>
   <dt>{{ __('efood.iban') }}</dt><dd>{{ $company->iban ? '••••'.substr($company->iban,-4) : '—' }}</dd>
   <dt>{{ __('efood.description') }}</dt><dd>{{ strip_tags($company->description ?? '') }}</dd>
  </dl>
 </div></div></section>
</div>
@endsection
