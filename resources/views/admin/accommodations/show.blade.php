@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
 <section class="content-header"><h1>{{ \App\Services\TranslationFallback::value($accommodation, 'title') }}</h1></section>
 <section class="content"><div class="box"><div class="box-body">
  <dl class="dl-horizontal">
   <dt>{{ __('front.category') }}</dt><dd>{{ \App\Services\TranslationFallback::value($accommodation->accommodationType, 'title') }}</dd>
   <dt>{{ __('panel.name_of_responsible_person') }}</dt><dd>{{ \App\Services\TranslationFallback::value($accommodation, 'manager') }}</dd>
   <dt>{{ __('panel.active') }}</dt><dd>{{ $accommodation->active ? __('notifications.yes') : __('notifications.no') }}</dd>
   <dt>{{ __('panel.total_rooms') }}</dt><dd>{{ $accommodation->total_rooms }} {{ __('panel.total_rooms') }}</dd>
   <dt>{{ __('panel.phone') }}</dt><dd>{{ $accommodation->telephone }}</dd>
   <dt>{{ __('panel.e_mail') }}</dt><dd>{{ $accommodation->email }}</dd>
   <dt>{{ __('panel.website') }}</dt><dd>{{ $accommodation->website }}</dd>
   <dt>Facebook</dt><dd>{{ $accommodation->facebook }}</dd>
   <dt>Twitter</dt><dd>{{ $accommodation->twitter }}</dd>
   <dt>{{ __('panel.meta_description') }}</dt><dd>{{ \App\Services\TranslationFallback::value($accommodation, 'meta_description') }}</dd>
   <dt>{{ __('panel.meta_keywords') }}</dt><dd>{{ \App\Services\TranslationFallback::value($accommodation, 'meta_keywords') }}</dd>
   <dt>{{ __('front.description') }}</dt><dd>{{ strip_tags(\App\Services\TranslationFallback::value($accommodation, 'description')) }}</dd>
  </dl>
  <div class="row">
   @foreach(['header', 'logo', 'image1', 'image2', 'image3'] as $imageField)
    @if(!empty($accommodation->{$imageField}))
     <div class="col-xs-3 form-group">
      <img width="100%" height="200" src="{{ asset('images/accommodations/'.$accommodation->{$imageField}) }}" alt="{{ \App\Services\TranslationFallback::value($accommodation, 'title') }}">
     </div>
    @endif
   @endforeach
  </div>
 </div></div></section>
</div>
@endsection
