@extends('admin.layouts.app')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>
                Albums
                @can ('create_albums', App\Album::class)
                    <small><a class="btn btn-primary" href="{{route('admin.albums.create')}}">{{ __('panel.add_new') }}</a></small>
                @endcan
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="row">
                <div class="col-xs-12">
                    <div class="box">
                        <!-- /.box-header -->
                        <div class="box-body">
                            <table id="example1" class="table table-bordered table-hover">
                                <thead>
                                <tr>
                                    <th>id</th>
                                    <th>{{ __('front.title') }}</th>
                                    <th>{{ __('panel.cover_image') }}</th>
                                    <th>{{ __('front.description') }}</th>
                                    @can ('view_albums','update_albums', App\Album::class)
                                        <th>{{ __('front.actions') }}</th>
                                    @endcan
                                </tr>
                                </thead>
                                @foreach ($albums as $album)
                                    <tbody>
                                    <tr>
                                        <td>{{$album->id}}</td>
                                        {{-- <td>
                                          @if( ! empty($album->category)){{ $album->category->name }}
                                          @else None
                                          @endif
                                        </td> --}}
                                        <td>{{$album->title}}</td>
                                        <td><img width="150px" height="150px"
                                                 src="{{asset('images/albums/'.$album->cover_image)}}"
                                                 alt="{{$album->title}}"></td>
                                        <td>{{Str::limit($album->description, 20)}}</td>
                                        <td>
                                            @can ('update_albums', App\Album::class)
                                                <a class="btn btn-primary" href="{{route('admin.albums.edit', $album->id)}}">{{ __('panel.edit') }}</a>
                                                -
                                            @endcan
                                            @can ('view_albums', App\Album::class)
                                                <a class="btn btn-primary" href="{{route('admin.albums.show', $album->id)}}">{{ __('panel.view') }}</a>
                                            @endcan
                                            @can ('delete_albums', \App\Models\unused\Album::class)
                                                <form action="{{ route('admin.albums.destroy', $album->id) }}"
                                                      method="POST">
                                                    {{ csrf_field() }}
                                                    {{ method_field('DELETE') }}
                                                    <br>
                                                    <button type="submit" class="btn btn-primary">{{ __('panel.delete') }}</button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                    </tbody>
                                @endforeach
                                <tfoot>
                                <tr>
                                    <th>id</th>
                                    <th>{{ __('front.title') }}</th>
                                    <th>{{ __('panel.cover_image') }}</th>
                                    <th>{{ __('front.description') }}</th>
                                    @can ('view_albums','update_albums', App\Album::class)
                                        <th>{{ __('front.actions') }}</th>
                                    @endcan
                                </tr>
                                </tfoot>
                            </table>
                            {{$albums->links()}}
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
