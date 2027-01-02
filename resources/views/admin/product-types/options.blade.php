@extends('admin.layouts.app')

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h1>
            {{ __('product_options.category_template') }} <small>{{ $productType->title }}</small>
            <a class="btn btn-warning" href="{{ route('admin.product-types.index') }}">
                {{ __('product_options.back_to_product_types') }}</a>
        </h1>
    </section>
    <section class="content">
        <div class="alert alert-info">{{ __('product_options.category_template_help') }}</div>
        @livewire('category-option-template-manager', ['productTypeId' => $productType->id], key('category-template-' . $productType->id))
    </section>
</div>
@endsection
