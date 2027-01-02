@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h1>{{ __('panel.product_types') }}
            <small><a class="btn btn-primary" href="{{ route('admin.product-types.create') }}">{{ __('panel.add_new') }}</a></small>
        </h1>
    </section>
    <section class="content"><div class="box"><div class="box-body table-responsive">
@include('partials.dashboard-filters', ['filterTotal' => $productTypes->total()])
        <table class="table table-bordered table-hover">
            <thead><tr>
                <th>id</th>
                <th>{{ __('efood.title') }}</th>
                <th>{{ __('panel.slug') }}</th>
                <th>{{ __('efood.product_count') }}</th>
                <th>{{ __('efood.template_group_count') }}</th>
                <th>{{ __('front.actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse($productTypes as $productType)
                <tr>
                    <td>{{ $productType->id }}</td>
                    <td>{{ $productType->title }}</td>
                    <td>{{ $productType->slug }}</td>
                    <td>{{ $productType->products_count }} {{ __('efood.product_count') }}</td>
                    <td>{{ $productType->option_template_groups_count }} {{ __('efood.template_group_count') }}</td>
                    <td>
                        <a class="btn btn-info btn-sm" href="{{ route('admin.product-types.options.index', $productType->id) }}">{{ __('product_options.category_template') }}</a>
                        <form method="post" action="{{ route('admin.product-types.destroy', $productType->id) }}" style="display:inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('panel.delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">{{ __('panel.no_records') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></section>
</div>
{{ $productTypes->links() }}
@endsection
