@extends('admin.layouts.app')

@section('content')
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        {{ __('front.events') }}
        @hasanyrole('Super-Admin|Admin')
          <small><a class="btn btn-primary" href="{{route('admin.events.create')}}">{{ __('front.new') }}</a></small>
        @endhasanyrole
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
                  <th>{{ __('panel.active') }}</th>
                  <th>{{ __('front.title') }}</th>
                  <th>{{ __('front.logo') }}</th>
                  <th>{{ __('front.description') }}</th>
                                      <th>{{ __('front.actions') }}</th>
                </tr>
                </thead>
                @foreach ($events as $event)
                  <tbody>
                  <tr>
                    <td>{{$event->id}}</td>
                    <td>{{$event->active?"yes":'no'}}</td>
                    <td>{{$event->title}}</td>
                    <td><img width="150px" height="150px" src="{{asset('images/events/'.$event->logo)}}" alt="{{$event->title}}"></td>
                    <td>{{Str::limit($event->description, 20)}}</td>
                    <td>
                    @hasanyrole('Super-Admin|Admin')
                        <a class="btn btn-primary" href="{{route('admin.events.edit', $event->id)}}">{{ __('panel.edit') }}</a> -
                      @endhasanyrole
                      @hasanyrole('Super-Admin|Admin')
                        <a class="btn btn-primary" href="{{route('admin.events.show', $event->id)}}">{{ __('panel.view') }}</a>
                      @endhasanyrole
                      @hasanyrole('Super-Admin|Admin')
                          <form action="{{ route('admin.events.destroy', $event->id) }}"
                                method="POST">
                              {{ csrf_field() }}
                              {{ method_field('DELETE') }}
                              <br>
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
                    <th>{{ __('panel.active') }}</th>
                    <th>{{ __('front.title') }}</th>
                    <th>{{ __('panel.image') }}</th>
                    <th>{{ __('front.description') }}</th>
                                          <th>{{ __('front.actions') }}</th>
                  </tr>
                </tfoot>
              </table>
              {{$events->links()}}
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
