@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
    <section class="content-header"><h1>{{ __('panel.create_new_product') }} </h1></section>
    <section class="content">
        <form method="post" action="{{ route('owner.products.store') }}" enctype="multipart/form-data">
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
