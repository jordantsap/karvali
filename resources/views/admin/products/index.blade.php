@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
 <section class="content-header"><h1>{{ __('front.products') }} <small><a class="btn btn-primary" href="{{ route('admin.products.create') }}">{{ __('panel.add_new') }}</a></small></h1></section>
 <section class="content"><div class="box"><div class="box-body">
  <form method="get" class="row">
   <div class="col-md-4"><select name="company_id" class="form-control"><option value="">{{ __('efood.all_companies') }}</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(request('company_id') == $company->id)>{{ $company->title }}</option>@endforeach</select></div>
   <div class="col-md-4"><select name="product_type" class="form-control"><option value="">{{ __('efood.all_categories') }}</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('product_type') == $category->id)>{{ $category->title }}</option>@endforeach</select></div>
   <div class="col-md-2"><button class="btn btn-info">{{ __('efood.filter') }}</button></div>
  </form><hr>
  <table class="table table-bordered table-hover"><thead><tr><th>id</th><th>{{ __('efood.active') }}</th><th>{{ __('efood.company') }}</th><th>{{ __('efood.menu_category') }}</th><th>{{ __('efood.title') }}</th><th>{{ __('efood.price') }}</th><th>{{ __('efood.discount_price') }}</th><th>{{ __('efood.stock') }}</th><th>{{ __('efood.sold_out') }}</th><th>{{ __('front.actions') }}</th></tr></thead><tbody>
  @forelse($products as $product)<tr><td>{{ $product->id }}</td><td>{{ $product->active ? __('notifications.yes') : __('notifications.no') }}</td><td>{{ $product->company?->title }}</td><td>{{ $product->category?->title }}</td><td>{{ $product->title }}</td><td>{{ number_format($product->effectivePrice(),2) }} €</td><td>{{ $product->discount_price ? number_format($product->discount_price,2).' €' : '—' }}</td><td>{{ $product->stock }}</td><td>{{ $product->sold_out ? __('notifications.yes') : __('notifications.no') }}</td><td><a class="btn btn-primary btn-sm" href="{{ route('admin.products.edit',$product->id) }}">{{ __('panel.edit') }}</a> <a class="btn btn-default btn-sm" href="{{ route('admin.products.show',$product->id) }}">{{ __('panel.view') }}</a> <a class="btn btn-info btn-sm" href="{{ route('admin.products.options.index',$product->id) }}">{{ __('product_options.manage') }}</a><form method="post" action="{{ route('admin.products.destroy',$product->id) }}" style="display:inline">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">{{ __('panel.delete') }}</button></form></td></tr>@empty<tr><td colspan="10">{{ __('panel.no_products') }}</td></tr>@endforelse
  </tbody></table>{{ $products->links() }}
 </div></div></section>
</div>
@endsection
