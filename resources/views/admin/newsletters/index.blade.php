@extends('admin.layouts.app')

@section('content')
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        {{ __('panel.newsletters') }}
        @hasanyrole('Super-Admin|Admin')
          <small><a class="btn btn-primary" href="{{route('admin.newsletters.create')}}">{{ __('front.new') }}</a></small>
        @endhasanyrole
      </h1>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
@include('partials.dashboard-filters', ['filterTotal' => $newsletters->total()])
              <table id="example1" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>id</th>
                  <th>{{ __('front.name') }}</th>
                  <th>{{ __('panel.e_mail_3') }}</th>
                  <th>{{ __('panel.created_at') }}</th>
                  @hasanyrole('Super-Admin|Admin')
                    <th>{{ __('front.actions') }}</th>
                  @endhasanyrole
                </tr>
                </thead>
                @foreach ($newsletters as $newsletter)
                  <tbody>
                  <tr>
                    <td>{{$newsletter->id}}</td>
                    <td>{{$newsletter->name}}</td>
                    <td>{{$newsletter->email}}</td>
                    <td>{{$newsletter->created_at}}</td>
                    <td>@hasanyrole('Super-Admin|Admin')
                      <a class="btn btn-primary" href="{{route('admin.newsletters.edit', $newsletter->id)}}">{{ __('panel.edit') }}</a> -
                    @endhasanyrole
                    @hasanyrole('Super-Admin|Admin')
                      <a class="btn btn-primary" href="{{route('admin.newsletters.show', $newsletter->id)}}">{{ __('panel.view') }}</a>
                      @endhasanyrole
                    @hasanyrole('Super-Admin|Admin')
                        <form action="{{ route('admin.newsletters.destroy', $newsletter->id) }}" method="POST" style="display:inline">
                            {{ csrf_field() }}{{ method_field('DELETE') }}
                            <button type="submit" class="btn btn-danger">{{ __('panel.delete') }}</button>
                        </form>
                    @endhasanyrole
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
                    @hasanyrole('Super-Admin|Admin')
                      <th>{{ __('front.actions') }}</th>
                    @endhasanyrole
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
