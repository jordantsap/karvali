@extends('admin.layouts.app')

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h1>
            {{ __('product_options.title') }} <small>{{ $product->title }}</small>
            <a class="btn btn-warning" href="{{ route($routePrefix . '.products.edit', $product->id) }}">
                {{ __('product_options.back_to_product') }}</a>
        </h1>
    </section>
    <section class="content">
        @livewire('product-options-manager', ['productId' => $product->id], key('product-options-' . $product->id))
    </section>
</div>
@endsection
