@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
    <section class="content-header"><h1>{{ __('panel.edit_attribute') . ' ' . \App\Services\TranslationFallback::value($attribute, 'title') }}</h1></section>
    @include('partials.alerts')
    <section class="content"><div class="box">
        @include('partials.attribute-form', [
            'action' => route('admin.attributes.update', $attribute->id),
            'method' => 'PATCH',
            'attribute' => $attribute ?? null,
            'productTypes' => $productTypes,
            'attributeTypes' => $attributeTypes,
        ])
    </div></section>
</div>
@endsection
