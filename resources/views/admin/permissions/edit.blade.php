@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
     {{ __('panel.edit_permission') }}
      {{-- <small>{{ __('panel.it_all_starts_here') }}</small> --}}
    </h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
      <form method="post" action="{{ route('admin.permissions.update', $permission->id) }}">
        @method('PUT')
        @csrf
        <div class="box-body">
          <div class="form-group">
            <label for="permissionname">{{ __('panel.permission_name') }}</label>
            <input type="text" name="name" value="{{$permission->name}}" class="form-control" id="permissionname" placeholder="{{ __('panel.enter_name') }}">
          </div>
        </div>
        <!-- /.box-body -->

        <div class="row">
          <div class="col-xs-6">
            <button type="submit" class="btn btn-primary btn-block">{{ __('front.submit') }}</button>
          </div>
          <div class="col-xs-6">
            <a class="btn btn-default btn-block" href="javascript:history.back()">{{ __('panel.go_back') }}</a>
          </div>
        </div>
      </form>
    </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
