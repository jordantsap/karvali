@extends('admin.layouts.app')

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>{{ __('panel.dashboard') }} <small>{{ __('panel.it_all_starts_here') }}</small></h1>
  </section>

  <section class="content">
    <div class="box">
      <div class="box-header with-border">
        <h3 class="box-title">{{ auth()->user()->username }} — {{ auth()->user()->getRoleNames()->implode(', ') }}</h3>
      </div>
      <div class="box-body">
        @hasrole('Customer')
          <div class="row">
            <div class="col-md-6">
              <div class="small-box bg-aqua">
                <div class="inner"><h3>{{ auth()->user()->bookings()->count() }}</h3><p>{{ __('front.my_bookings') }}</p></div>
                <a href="{{ route('front.my-bookings') }}" class="small-box-footer">{{ __('front.my_bookings') }} <i class="fa fa-arrow-circle-right"></i></a>
              </div>
            </div>
            <div class="col-md-6">
              <div class="small-box bg-green">
                <div class="inner"><h3>{{ auth()->user()->orders()->count() }}</h3><p>{{ __('front.my_orders') }}</p></div>
                <a href="{{ route('front.my-orders') }}" class="small-box-footer">{{ __('front.my_orders') }} <i class="fa fa-arrow-circle-right"></i></a>
              </div>
            </div>
          </div>
        @else
          @if(auth()->user()->currentMembership && auth()->user()->currentMembership->end_date > now())
            <p>{{ __('panel.you_have_an_active_subscription') }}</p>
            <p>{{ __('panel.plan') }} {{ auth()->user()->currentMembership->plan?->name }}</p>
            <p>{{ __('panel.start_date_2') }} {{ auth()->user()->currentMembership->start_date }}</p>
            <p>{{ __('panel.end_date_2') }} {{ auth()->user()->currentMembership->end_date }}</p>
          @else
            <p>{{ __('panel.you_do_not_have_an_active_subscription') }}</p>
          @endif
        @endhasrole
      </div>
    </div>
  </section>
</div>
@endsection
