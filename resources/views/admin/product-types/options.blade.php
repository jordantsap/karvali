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
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif
        <div class="alert alert-info">{{ __('product_options.category_template_help') }}</div>

        @forelse($productType->optionTemplateGroups as $group)
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">{{ $group->title }}
                    <small>({{ $group->selection_type === 'single' ? __('product_options.type_single') : __('product_options.type_multiple') }}{{ $group->is_required ? ' · ' . __('product_options.required') : '' }})</small>
                </h3>
            </div>
            <div class="box-body">
                <form method="post" action="{{ route('admin.product-types.options.groups.update', [$productType->id, $group->id]) }}">
                    @csrf @method('PUT')
                    @include('auth.products.partials.option-group-fields', ['group' => $group])
                    <button type="submit" class="btn btn-primary">{{ __('product_options.save') }}</button>
                </form>
                <form method="post" class="pull-right" style="margin-top:-34px"
                      action="{{ route('admin.product-types.options.groups.destroy', [$productType->id, $group->id]) }}"
                      onsubmit="return confirm('{{ __('product_options.delete_confirm') }}')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger">{{ __('product_options.delete') }}</button>
                </form>

                <hr>
                @forelse($group->options as $option)
                <form method="post" class="form-inline" style="margin-bottom:8px"
                      action="{{ route('admin.product-types.options.update', [$productType->id, $option->id]) }}">
                    @csrf @method('PUT')
                    @include('auth.products.partials.option-fields', ['option' => $option])
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('product_options.save') }}</button>
                </form>
                <form method="post" style="margin:-38px 0 8px 0" class="pull-right"
                      action="{{ route('admin.product-types.options.destroy', [$productType->id, $option->id]) }}"
                      onsubmit="return confirm('{{ __('product_options.delete_confirm') }}')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">{{ __('product_options.delete') }}</button>
                </form>
                <div class="clearfix"></div>
                @empty
                <p>{{ __('product_options.no_options') }}</p>
                @endforelse

                <h4>{{ __('product_options.add_option') }}</h4>
                <form method="post" class="form-inline"
                      action="{{ route('admin.product-types.options.store', [$productType->id, $group->id]) }}">
                    @csrf
                    @include('auth.products.partials.option-fields', ['option' => null])
                    <button type="submit" class="btn btn-success btn-sm">{{ __('product_options.add_option') }}</button>
                </form>
            </div>
        </div>
        @empty
        <div class="alert alert-info">{{ __('product_options.no_groups') }}</div>
        @endforelse

        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('product_options.add_group') }}</h3>
            </div>
            <div class="box-body">
                <form method="post" action="{{ route('admin.product-types.options.groups.store', $productType->id) }}">
                    @csrf
                    @include('auth.products.partials.option-group-fields', ['group' => null])
                    <button type="submit" class="btn btn-success">{{ __('product_options.add_group') }}</button>
                </form>
            </div>
        </div>
    </section>
</div>
@endsection
