@extends('layouts.main')
@section('title', __('head.thankyoupagetitle'))
@section('meta_description', __('meta.thankyoupagedescription'))
@section('meta_keywords', 'thank you order, product order confirmed,')

@section('content')
<!-- Page Content -->
<div class="container">
  <div id="pages">
    <div class="row text-center">
      
      <div class="col-xs-8 col-xs-offset-2">
        <div class="thank-you-section">
          <h1>{{__('cart.thankyoufor')}} <br> {{__('cart.yourorder')}}!</h1>
          @include('cart.partials.checkout-steps', ['activeStep' => 3])
          <p>{{__('cart.confirmemailsend')}}</p>
          <p>{{ __('front.order_next_steps') }}</p>
          @auth
            @hasanyrole('Customer|Company/Products Owner|Accommodation/Rooms Owner|Venue/Events Owner|Group/Events Owner')
              <a class="btn btn-primary btn-block" href="{{ route('admin.my-orders') }}">{{ __('panel.orders_i_placed') }}</a>
            @else
              <a class="btn btn-primary btn-block" href="{{ route('admin.dashboard') }}">{{ __('panel.dashboard') }}</a>
            @endhasanyrole
          @else
            <p>{{ __('front.guest_order_note') }}</p>
          @endauth
          <a class="btn btn-success btn-block" href="{{ route('front.companies') }}">{{ __('front.buy_again') }}</a>
        <div class="spacer"></div>
          <a class="btn btn-default btn-block" href="{{ url('/') }}" class="button">{{__('cart.gotohomepage')}}</a>
        </div>
      </div>

    </div>
  </div><br>
</div>
@endsection
