@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      {{ __('panel.create_permission') }}
      {{-- <small>{{ __('panel.it_all_starts_here') }}</small> --}}
    </h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
      <form method="post" action="{{ route('admin.permissions.store') }}">
        @csrf
        <div class="box-body">
          <div class="form-group">
            <label for="name">{{ __('panel.permission_name') }}</label>
            <input type="text" class="form-control" name="name" id="name" placeholder="{{ __('panel.enter_name') }}" required>
          </div>
        </div>
        <!-- /.box-body -->

        <div class="box-footer">
          <button type="submit" class="btn btn-primary">{{ __('front.submit') }}</button>
        </div>
      </form>
    </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
