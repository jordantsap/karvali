@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
 <section class="content-header"><h1>{{ __('panel.companies') }} <small><a class="btn btn-primary" href="{{ route('admin.companies.create') }}">{{ __('front.new') }}</a></small></h1></section>
 <section class="content"><div class="box"><div class="box-body">
  <form method="get" class="row"><div class="col-md-4"><select name="company_type" class="form-control"><option value="">{{ __('efood.all_categories') }}</option>@foreach($companytypes as $type)<option value="{{ $type->id }}" @selected(request('company_type') == $type->id)>{{ $type->title }}</option>@endforeach</select></div><div class="col-md-2"><button class="btn btn-info">{{ __('efood.filter') }}</button></div></form><hr>
  <table class="table table-bordered table-hover"><thead><tr><th>id</th><th>{{ __('efood.active') }}</th><th>{{ __('efood.shop_type') }}</th><th>{{ __('efood.title') }}</th><th>{{ __('efood.area') }}</th><th>{{ __('efood.delivery_enabled') }}</th><th>{{ __('efood.pickup_enabled') }}</th><th>{{ __('efood.minimum_order') }}</th><th>{{ __('efood.delivery_fee') }}</th><th>{{ __('front.actions') }}</th></tr></thead><tbody>
  @forelse($companies as $company)<tr><td>{{ $company->id }}</td><td>{{ $company->active ? __('notifications.yes') : __('notifications.no') }}</td><td>{{ $company->category?->title }}</td><td>{{ $company->title }}</td><td>{{ $company->area }}</td><td>{{ $company->delivery_enabled ? __('notifications.yes') : __('notifications.no') }}</td><td>{{ $company->pickup_enabled ? __('notifications.yes') : __('notifications.no') }}</td><td>{{ number_format($company->minimum_order ?? 0,2) }} €</td><td>{{ number_format($company->delivery_fee ?? config('shop.shipping_cost'),2) }} €</td><td><a class="btn btn-primary btn-sm" href="{{ route('admin.companies.edit',$company->id) }}">{{ __('panel.edit') }}</a> <a class="btn btn-default btn-sm" href="{{ route('admin.companies.show',$company->id) }}">{{ __('panel.view') }}</a><form method="post" action="{{ route('admin.companies.destroy',$company->id) }}" style="display:inline">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">{{ __('panel.delete') }}</button></form></td></tr>@empty<tr><td colspan="10">{{ __('panel.no_records') }}</td></tr>@endforelse
  </tbody></table>{{ $companies->links() }}
 </div></div></section>
</div>
@endsection
