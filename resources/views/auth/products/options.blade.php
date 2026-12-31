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
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        {{-- Πρότυπα τύπου καταστήματος (E1): ένα πάτημα, μόνο ό,τι λείπει. --}}
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('product_options.templates') }}</h3>
            </div>
            <div class="box-body">
                <p>{{ __('product_options.templates_help') }}</p>
                @foreach(['food','coffee','grocery','clothing','general'] as $template)
                <form method="post" style="display:inline-block;margin:0 6px 6px 0"
                      action="{{ route($routePrefix . '.products.options.template', $product->id) }}">
                    @csrf
                    <input type="hidden" name="template" value="{{ $template }}">
                    <button type="submit" class="btn btn-info">
                        {{ __('product_options.template_' . $template) }}
                    </button>
                </form>
                @endforeach
            </div>
        </div>

        {{-- Υπάρχουσες ομάδες με τις επιλογές τους --}}
        @forelse($product->optionGroups as $group)
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">{{ $group->title }}
                    <small>({{ $group->selection_type === 'single' ? __('product_options.type_single') : __('product_options.type_multiple') }}{{ $group->is_required ? ' · ' . __('product_options.required') : '' }})</small>
                </h3>
            </div>
            <div class="box-body">
                <form method="post" action="{{ route($routePrefix . '.products.options.groups.update', [$product->id, $group->id]) }}">
                    @csrf @method('PUT')
                    @include('auth.products.partials.option-group-fields', ['group' => $group])
                    <button type="submit" class="btn btn-primary">{{ __('product_options.save') }}</button>
                </form>
                <form method="post" class="pull-right" style="margin-top:-34px"
                      action="{{ route($routePrefix . '.products.options.groups.destroy', [$product->id, $group->id]) }}"
                      onsubmit="return confirm('{{ __('product_options.delete_confirm') }}')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger">{{ __('product_options.delete') }}</button>
                </form>

                <hr>
                @forelse($group->options as $option)
                <form method="post" class="form-inline" style="margin-bottom:8px"
                      action="{{ route($routePrefix . '.products.options.update', [$product->id, $option->id]) }}">
                    @csrf @method('PUT')
                    @include('auth.products.partials.option-fields', ['option' => $option])
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('product_options.save') }}</button>
                </form>
                <form method="post" style="margin:-38px 0 8px 0" class="pull-right"
                      action="{{ route($routePrefix . '.products.options.destroy', [$product->id, $option->id]) }}"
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
                      action="{{ route($routePrefix . '.products.options.store', [$product->id, $group->id]) }}">
                    @csrf
                    @include('auth.products.partials.option-fields', ['option' => null])
                    <button type="submit" class="btn btn-success btn-sm">{{ __('product_options.add_option') }}</button>
                </form>
            </div>
        </div>
        @empty
        <div class="alert alert-info">{{ __('product_options.no_groups') }}</div>
        @endforelse

        {{-- Νέα ομάδα --}}
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('product_options.add_group') }}</h3>
            </div>
            <div class="box-body">
                <form method="post" action="{{ route($routePrefix . '.products.options.groups.store', $product->id) }}">
                    @csrf
                    @include('auth.products.partials.option-group-fields', ['group' => null])
                    <button type="submit" class="btn btn-success">{{ __('product_options.add_group') }}</button>
                </form>
            </div>
        </div>
    </section>
</div>
@endsection
