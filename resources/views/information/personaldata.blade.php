@extends('layouts.main')
@section('title', __('info.personaldata_1'))
@section('meta_description', __('meta.personaldatapagedescription')) @section('meta_keywords', __('meta.personaldatapagekeywords'))

@section('content')
<!-- Page Content -->
<div class="container">
  <div id="personaldata">
    <!-- Page Heading -->
    <h1 class="text-center">{{__('page.personaldata')}}</h1>
    <div class="divider"></div>
    <br>
    <!-- Project One -->
    <div class="row">
      @include('information.sidebar')
      <div class="col-xs-10">

        <p>{{ __('info.personaldata_2') }}
          <span class="badge">http://www.nea-karvali.gr</span>
        </p>


        <h2>{{ __('info.personaldata_3') }}</h2>

        <p>{{ __('info.personaldata_4') }}</p>

        <h3>{{ __('info.personaldata_5') }}</h3>

        <h4>{{ __('info.personaldata_6') }}</h4>

        <p>{{ __('info.personaldata_7') }}</p>
        <ul>
          <li>{{ __('info.personaldata_8') }}</li>
          <li>{{ __('info.personaldata_9') }}</li>
          <li>{{ __('info.personaldata_10') }}</li>
          <li>{{ __('info.personaldata_11') }}</li>
          <li>{{ __('info.personaldata_12') }}</li>
        </ul>

        <h4>{{ __('info.personaldata_13') }}</h4>

        <p>{{ __('info.personaldata_14') }}</p>

        <h4>{{ __('info.personaldata_15') }}</h4>

        <p>{{ __('info.personaldata_16') }}</p>

        <h2>{{ __('info.personaldata_17') }}</h2>

        <p>{{ __('info.personaldata_18') }}</p>
        <ul>
          <li>{{ __('info.personaldata_19') }}</li>
          <li>{{ __('info.personaldata_20') }}</li>
          <li>{{ __('info.personaldata_21') }}</li>
          <li>{{ __('info.personaldata_22') }}</li>
          <li>{{ __('info.personaldata_23') }}</li>
          <li>{{ __('info.personaldata_24') }}</li>
          <li>{{ __('info.personaldata_25') }}</li>
        </ul>

        <h2>{{ __('info.personaldata_26') }}</h2>

        <h3>{{ __('info.personaldata_27') }}</h3>
        <p>{{ __('info.personaldata_28') }}</p>
        <ul>
          <li>{{ __('info.personaldata_29') }}</li>
          <li>{{ __('info.personaldata_30') }}</li>
          <li>{{ __('info.personaldata_31') }}</li>
          <li>{{ __('info.personaldata_32') }}</li>
        </ul>

        <h3>{{ __('info.personaldata_33') }}</h3>
        <p>{{ __('info.personaldata_34') }}</p>
        <ul>
          <li>
            <p><strong>{{ __('info.personaldata_35') }}</strong></p>

            <p>{{ __('info.personaldata_36') }}</p>

            <p>{{ __('info.personaldata_37') }}</p>

            <p>{{ __('info.personaldata_38') }}
              <a href="https://policies.google.com/privacy?hl=en">https://policies.google.com/privacy?hl=en</a>
            </p>
          </li>
        </ul>


        <h2>{{ __('info.personaldata_39') }}</h2>
        <p>{{ __('info.personaldata_40') }}</p>

        <p>{{ __('info.personaldata_41') }}</p>


        <h2>{{ __('info.personaldata_42') }}</h2>

        <p>{{ __('info.personaldata_43') }}</p>

        <h2>{{ __('info.personaldata_44') }}</h2>

        <p>{{ __('info.personaldata_45') }}</p>

        <p>{{ __('info.personaldata_46') }}</p>

        <p>{{ __('info.personaldata_47') }}</p>


        <h2>{{ __('info.personaldata_48') }}</h2>
        <p>{{ __('info.personaldata_49') }}</p>
        <ul>
          <li>{{ __('info.personaldata_50') }}</li>

          <li>{{ __('info.personaldata_51') }}</li>
        </ul>

      </div>

    </div>

  </div>
  <!-- /.row -->


</div>
<!-- /.container -->
</div>
<br> @endsection
