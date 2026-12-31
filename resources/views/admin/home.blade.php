@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      {{ __('panel.dashboard') }}
      <small>{{ __('panel.it_all_starts_here') }}</small>
    </h1>
     <ol class="breadcrumb">
      <li><a href="#"><i class="fa fa-dashboard"></i> {{ __('front.home') }}</a></li>
      <li><a href="#">{{ __('panel.examples') }}</a></li>
      <li class="active">{{ __('panel.blank_page') }}</li>
    </ol>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
      <div class="box-header with-border">
        <h1 class="box-title"><b>{{ __('panel.needs') }}</b></h1>

        <div class="box-tools pull-right">
          <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip" title="{{ __('panel.collapse') }}">
            <i class="fa fa-minus"></i></button>
        </div>
      </div>
      <div class="box-body">
          @hasrole('Customer')
          @if(auth()->user()->bookings())
              @foreach(auth()->user()->bookings() as $booking)
                  {{$booking->user?->email}}
              @endforeach
          @endif
          @else
          @if(auth()->user()->currentMembership && auth()->user()->currentMembership->end_date > now())
              <p>{{ __('panel.you_have_an_active_subscription') }}</p>
              <p>{{ __('panel.plan') }} {{ auth()->user()->currentMembership->plan?->name }}</p>
              <p>{{ __('panel.start_date_2') }} {{ auth()->user()->currentMembership->start_date }}</p>
              <p>{{ __('panel.end_date_2') }} {{ auth()->user()->currentMembership->end_date }}</p>
          @else
              <p>{{ __('panel.you_do_not_have_an_active_subscription') }}</p>
          @endif

          @if(auth()->user()->companies()->count())
              has companies
          @endif
          @if(auth()->user()->accommodations()->count())
              has accommodations
          @endif
          @if(auth()->user()->venues()->count())
              has venues
          @endif
              @endhasrole
      </div>
      <!-- /.box-body -->
       <div class="box-footer">
        {{ __('panel.footer') }}
      </div>
      <!-- /.box-footer-->
    </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
