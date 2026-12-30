@extends('layouts.main') @section('title', __('info.privacy_1')) @section('meta_description',
__('meta.privacypagedescription')) @section('meta_keywords', __('meta.privacypagekeywords'))
@section('content')
<!-- Page Content -->
<div class="container">
  <div id="privacy">
    <!-- Page Heading -->
    <h1 class="text-center">{{__('page.privacy')}}</h1>
    <div class="divider"></div>
    <br>
    <div class="row">
      @include('information.sidebar')

      <div class="col-xs-10">

        <h2>{{ __('info.privacy_2') }} <div class="badge">www.nea-karvali.gr</div></h2>
        <h2>{{ __('info.privacy_3') }}</h2>

        <p>{{ __('info.privacy_4') }}</p>

        <p>{{ __('info.privacy_5') }}</p>

        <h2>{{ __('info.privacy_6') }}</h2>

        <p>{{ __('info.privacy_7') }}</p>

        <h2>{{ __('info.privacy_8') }}</h2>

        <p>{{ __('info.privacy_9') }}</p>

        <h2>{{ __('info.privacy_10') }}</h2>

        <p>{{ __('info.privacy_11') }}</p>

        <h2>{{ __('info.privacy_12') }}</h2>

        <p>{{ __('info.privacy_13') }}
        </p>

        <p>{{ __('info.privacy_14') }}</p>

        <h2>{{ __('info.privacy_15') }}</h2>

        <p>{{ __('info.privacy_16') }}</p>

        <p>{{ __('info.privacy_17') }}</p>

        <p>{{ __('info.privacy_18') }}
        </p>

        <h2>{{ __('info.privacy_19') }}</h2>

        <p>{{ __('info.privacy_20') }}</p>

        <h2>{{ __('info.privacy_21') }}</h2>

        <p>{{ __('info.privacy_22') }}</p>

        <h2>{{ __('info.privacy_23') }}</h2>

        <p>{{ __('info.privacy_24') }}
          <a href="mailto:{{env('MY_EMAIL')}}">email</a> {{ __('info.privacy_25') }}
          <a href="tel:{{env('MY_MOBILE')}}">{{ __('info.privacy_26') }}</a> {{env('MY_MOBILE')}}.</p>


      </div>

    </div>

  </div>
  <!-- /.row -->


</div>
<!-- /.container -->
</div>
<br> @endsection
