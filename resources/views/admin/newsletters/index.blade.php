@extends('admin.layouts.app')

@section('content')
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        {{ __('panel.newsletters') }}
        @can ('create_newsletters', App\Models\Newsletter::class)
          <small><a class="btn btn-primary" href="{{route('admin.newsletters.create')}}">{{ __('front.new') }}</a></small>
        @endcan
      </h1>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
              <table id="example1" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>id</th>
                  <th>{{ __('front.name') }}</th>
                  <th>{{ __('panel.e_mail_3') }}</th>
                  <th>{{ __('panel.created_at') }}</th>
                  @can ('view_newsletters','update_newsletters', App\Models\Newsletter::class)
                    <th>{{ __('front.actions') }}</th>
                  @endcan
                </tr>
                </thead>
                @foreach ($newsletters as $newsletter)
                  <tbody>
                  <tr>
                    <td>{{$newsletter->id}}</td>
                    <td>{{$newsletter->name}}</td>
                    <td>{{$newsletter->email}}</td>
                    <td>{{$newsletter->created_at}}</td>
                    <td>@can ('update_newsletters', App\Models\Newsletter::class)
                      <a class="btn btn-primary" href="{{route('admin.newsletters.edit', $newsletter->id)}}">{{ __('panel.edit') }}</a> -
                    @endcan
                    @can ('view_newsletters', App\Models\Newsletter::class)
                      <a class="btn btn-primary" href="{{route('admin.newsletters.show', $newsletter->id)}}">{{ __('panel.view') }}</a>
                      @endcan
                    </td>
                  </tr>
                  </tbody>
                @endforeach
                <tfoot>
                  <tr>
                    <th>id</th>
                    <th>{{ __('front.name') }}</th>
                    <th>{{ __('panel.e_mail') }}</th>
                    <th>{{ __('panel.created_at') }}</th>
                    @can ('view_newsletters','update_newsletters', App\Models\Newsletter::class)
                      <th>{{ __('front.actions') }}</th>
                    @endcan
                  </tr>
                </tfoot>
              </table>
              {{$newsletters->links()}}
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->


          <!-- /.box -->
        </div>
        <!-- /.col -->
      </div>
      <!-- /.row -->
    </section>
    <!-- /.content -->
  </div>
@endsection
