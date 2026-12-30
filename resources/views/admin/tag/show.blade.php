@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      {{ __('panel.blank_page') }}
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
        <h3 class="box-title">{{ __('front.title') }}</h3>

        <div class="box-tools pull-right">
          <button type="button" class="btn btn-box-tool" data-widget="collapse" data-toggle="tooltip" title="{{ __('panel.collapse') }}">
            <i class="fa fa-minus"></i></button>
          <button type="button" class="btn btn-box-tool" data-widget="remove" data-toggle="tooltip" title="{{ __('front.remove') }}">
            <i class="fa fa-times"></i></button>
        </div>
      </div>
      <div class="box-body">
        {{ __('panel.start_creating_your_amazing_application') }}
      </div>
      <!-- /.box-body -->
      {{-- <div class="box-footer">
        {{ __('panel.footer') }}
      </div> --}}
      <!-- /.box-footer-->
    </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
