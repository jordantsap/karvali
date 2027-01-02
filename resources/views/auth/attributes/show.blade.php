@extends('admin.layouts.app')

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>
      {{ __('panel.attribute') }} {{ \App\Services\TranslationFallback::value($attribute, 'title') }}
{{--      @can ('update', App\Models\Attribute::class)--}}
        <small>@if($attribute->canBeManagedBy(auth()->user()))<a class="btn btn-primary" href="{{route('owner.attributes.edit', $attribute->id)}}">{{ __('panel.edit') }}</a>@endif -
            <a class="btn btn-warning" href="javascript:history.back()">{{ __('panel.go_back') }}</a></small>
{{--      @endcan--}}
    </h1>
  </section>

  <section class="content">

    <div class="box">
      <div class="box-body">
        <div class="col-sm-6 form-group">
          <label for="title">{{ __('front.title') }}</label>
          <input type="text" class="form-control" id="title" placeholder="{{ \App\Services\TranslationFallback::value($attribute, 'title') }}" value="{{ \App\Services\TranslationFallback::value($attribute, 'title') }}" readonly>
        </div>

        <div class="col-sm-6">

          <div class="form-group">
            <label for="productType">{{ __('front.category') }}</label>
            <div class="col-xs-12 input-group">
                <input class="form-control" type="text" placeholder="{{ \App\Services\TranslationFallback::value($attribute->productType, 'title') }}" value="{{ \App\Services\TranslationFallback::value($attribute->productType, 'title') }}" readonly>
            </div>
          </div>
        </div>

        <div class="col-sm-6">

          <div class="form-group">
            <label for="attribute_type">{{ __('panel.type') }}</label>
            <div class="col-xs-12 input-group">
                @if( ! empty($attribute->attributeType))
                <input class="form-control" type="text" placeholder="{{$attribute->attributeType->type}}" readonly>
                @else Null
                @endif
            </div>
          </div>
        </div>

      </div>
      <!-- /.box-body -->
    </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
