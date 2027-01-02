@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
 <section class="content-header"><h1>{{ $product->title }} <small><a class="btn btn-primary" href="{{ route('owner.products.edit',$product->id) }}">{{ __('panel.edit') }}</a> <a class="btn btn-info" href="{{ route('owner.products.options.index',$product->id) }}">{{ __('product_options.manage') }}</a></small></h1></section>
 <section class="content"><div class="box"><div class="box-body">
  <dl class="dl-horizontal">
   <dt>{{ __('efood.company') }}</dt><dd>{{ $product->company?->title }}</dd>
   <dt>{{ __('efood.menu_category') }}</dt><dd>{{ $product->category?->title }}</dd>
   <dt>{{ __('efood.sku') }}</dt><dd>{{ $product->sku }}</dd>
   <dt>{{ __('efood.price') }}</dt><dd>{{ number_format($product->price,2) }} €</dd>
   <dt>{{ __('efood.discount_price') }}</dt><dd>{{ $product->discount_price ? number_format($product->discount_price,2).' €' : '—' }}</dd>
   <dt>{{ __('efood.stock') }}</dt><dd>{{ $product->stock }}</dd>
   <dt>{{ __('efood.unit_type') }}</dt><dd>{{ __('efood.unit_'.$product->unit_type) }} {{ $product->weight_or_volume }}</dd>
   <dt>{{ __('efood.vat_rate') }}</dt><dd>{{ $product->vat_rate }}%</dd>
   <dt>{{ __('efood.preparation_minutes') }}</dt><dd>{{ $product->preparation_minutes }}</dd>
   <dt>{{ __('efood.calories') }}</dt><dd>{{ $product->calories }}</dd>
   <dt>{{ __('efood.allergens') }}</dt><dd>{{ collect($product->allergens ?? [])->map(fn($a)=>__('efood.allergen_'.$a))->implode(', ') }}</dd>
   <dt>{{ __('efood.ingredients') }}</dt><dd>{{ $product->ingredients }}</dd>
   <dt>{{ __('efood.description') }}</dt><dd>{{ strip_tags($product->description ?? '') }}</dd>
  </dl>
 </div></div></section>
</div>
@endsection
