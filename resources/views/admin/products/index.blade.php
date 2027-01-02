@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
 <section class="content-header"><h1>{{ __('front.products') }} </h1></section>
 <section class="content"><div class="box"><div class="box-body">
  @include('partials.dashboard-filters', ['filterTotal' => $products->total()])
  <table class="table table-bordered table-hover"><thead><tr><th>id</th><th>{{ __('efood.active') }}</th><th>{{ __('efood.company') }}</th><th>{{ __('efood.menu_category') }}</th><th>{{ __('efood.title') }}</th><th>{{ __('efood.price') }}</th><th>{{ __('efood.discount_price') }}</th><th>{{ __('efood.stock') }}</th><th>{{ __('efood.sold_out') }}</th><th>{{ __('front.actions') }}</th></tr></thead><tbody>
  @forelse($products as $product)<tr><td>{{ $product->id }}</td><td>{{ $product->active ? __('notifications.yes') : __('notifications.no') }}</td><td>{{ \App\Services\TranslationFallback::value($product->company, 'title') }}</td><td>{{ \App\Services\TranslationFallback::value($product->category, 'title') }}</td><td>{{ \App\Services\TranslationFallback::value($product, 'title') }}</td><td>{{ number_format($product->effectivePrice(),2) }} €</td><td>{{ $product->discount_price ? number_format($product->discount_price,2).' €' : '—' }}</td><td>{{ $product->stock }}</td><td>{{ $product->sold_out ? __('notifications.yes') : __('notifications.no') }}</td><td><a class="btn btn-default btn-sm" href="{{ route('admin.products.show',$product->id) }}">{{ __('panel.view') }}</a> <form method="post" action="{{ route('admin.products.destroy',$product->id) }}" style="display:inline">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">{{ __('panel.delete') }}</button></form></td></tr>@empty<tr><td colspan="10">{{ __('panel.no_products') }}</td></tr>@endforelse
  </tbody></table>{{ $products->links() }}
 </div></div></section>
</div>
@endsection
