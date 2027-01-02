@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
    <section class="content-header"><h1>{{ __('panel.edit_product') }} <small>{{ $product->title }}</small> <a class="btn btn-primary" href="{{ route('admin.products.options.index', $product->id) }}">{{ __('product_options.manage') }}</a></h1></section>
    <section class="content">
        <form method="post" action="{{ route('admin.products.update', $product->id) }}" enctype="multipart/form-data">
            @method('PUT')
@csrf
            @include('partials.efood.product-fields')
            <div class="box"><div class="box-footer">
                <button type="submit" class="btn btn-primary">{{ __('efood.save') }}</button>
                <a class="btn btn-default" href="javascript:history.back()">{{ __('panel.go_back') }}</a>
            </div></div>
        </form>
    </section>
</div>
@endsection
