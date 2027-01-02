@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
    <section class="content-header"><h1>{{ __('panel.create_new_attribute') }}</h1></section>
    @include('partials.alerts')
    <section class="content"><div class="box">
        @include('partials.attribute-form', [
            'action' => route('admin.attributes.store'),
            'method' => 'POST',
            'attribute' => $attribute ?? null,
            'productTypes' => $productTypes,
            'attributeTypes' => $attributeTypes,
        ])
    </div></section>
</div>
@endsection
