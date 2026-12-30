@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      Newsletter : {{$newsletter->email}}
      @can ('update_newsletters', App\Models\Newsletter::class)
        <small><a class="btn btn-primary" href="{{route('admin.newsletters.edit', $newsletter->id)}}">{{ __('panel.edit') }}</a> - <a class="btn btn-warning" href="javascript:history.back()">{{ __('panel.go_back') }}</a></small>
      @endcan
    </h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
      <div class="box-body">
        <div class="form-group">
          <label for="title">{{ __('panel.user_name') }}</label>
          <input type="text" class="form-control" id="title" placeholder="{{$newsletter->name}}" value="{{$newsletter->name}}" readonly>
        </div>
        <div class="form-group">
          <label for="unsubscribe">{{ __('bottom.newsletter_unsubscribe') }}</label>
          <input type="text" class="form-control" id="unsubscribe" value="{{ $newsletter->unsubscribeUrl() }}" readonly>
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
