@extends('admin.layouts.app')

@section('content')
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        Groups
        @hasanyrole('Super-Admin|Admin')

        @endhasanyrole
      </h1>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
@include('partials.dashboard-filters', ['filterTotal' => $groups->total()])
              <table id="example1" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>id</th>
                  <th>{{ __('panel.active') }}</th>
                  <th>{{ __('front.category') }}</th>
                  <th>{{ __('front.title') }}</th>
                  <th>{{ __('front.logo') }}</th>
                  <th>{{ __('front.description') }}</th>
                  @hasanyrole('Super-Admin|Admin')
                    <th>{{ __('front.actions') }}</th>
                  @endhasanyrole
                </tr>
                </thead>
                @foreach ($groups as $group)
                  <tbody>
                  <tr>
                    <td>{{$group->id}}</td>
                    <td>{{$group->active?"yes":'no'}}</td>
                    <td>
                      {{-- @if( ! empty($group->category)){{ $group->category->name }}
                      @else None
                      @endif --}}
                    </td>
                    <td>{{ \App\Services\TranslationFallback::value($group, 'title') }}</td>
                    <td><img width="150px" height="150px" src="{{asset('images/venues/'.$group->logo)}}" alt="{{ \App\Services\TranslationFallback::value($group, 'title') }}"></td>
                    <td>{{ Str::limit(\App\Services\TranslationFallback::value($group, 'description'), 20) }}</td>
                    <td>
                    @hasanyrole('Super-Admin|Admin')

                      @endhasanyrole
                      @hasanyrole('Super-Admin|Admin')
                        <a class="btn btn-primary" href="{{route('admin.teams.show', $group->id)}}">{{ __('panel.view') }}</a>
                      @endhasanyrole
                        @hasanyrole('Super-Admin|Admin')
                            <form action="{{ route('admin.teams.destroy', $group->id) }}"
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
                    @hasanyrole('Super-Admin|Admin')
                      <th>{{ __('front.actions') }}</th>
                    @endhasanyrole
                  </tr>
                </tfoot>
              </table>
              {{$groups->links()}}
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
