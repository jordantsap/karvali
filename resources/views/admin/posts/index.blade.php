@extends('admin.layouts.app')

@section('content')
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        {{ __('panel.posts') }}
        @can ('create-posts')
          <small><a class="btn btn-primary" href="{{route('admin.posts.create')}}">{{ __('panel.add_new') }}</a></small>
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
                  <th>{{ __('panel.active') }}</th>
                  <th>{{ __('front.category') }}</th>
                  <th>{{ __('front.title') }}</th>
                  <th>{{ __('panel.image') }}</th>
                  <th>{{ __('front.description') }}</th>
                  @can ('view-posts', App\Post::class)
                    <th>{{ __('front.actions') }}</th>
                  @endcan
                </tr>
                </thead>
                @foreach ($posts as $post)
                  <tbody>
                  <tr>
                    <td>{{$post->id}}</td>
                    <td>{{$post->active?"yes":'no'}}</td>
                    <td>
                      @if( ! empty($post->category)){{ $post->category->name }}
                      @else None
                      @endif
                    </td>
                    <td>{{$post->title}}</td>
                    <td><img width="150px" height="150px" src="{{asset('images/posts/'.$post->image)}}" alt="{{$post->title}}"></td>
                    <td>{{Str::limit($post->description, 20)}}</td>
                    <td>
                    @if (auth()->user()->hasAnyRole(['Super-Admin','Admin']) || $post->user_id === auth()->id())
                      <a class="btn btn-primary" href="{{route('admin.posts.edit', $post->id)}}">{{ __('panel.edit') }}</a> -
                    @endif
                    @if (auth()->user()->hasAnyRole(['Super-Admin','Admin']) || $post->user_id === auth()->id())
                      <a class="btn btn-primary" href="{{route('admin.posts.show', $post->id)}}">{{ __('panel.view') }}</a>
                    @endif
                    @if (auth()->user()->can('delete-posts') || $post->user_id === auth()->id())
                        <form action="{{ route('admin.posts.destroy', $post->id) }}"
                              method="POST">
                            {{ csrf_field() }}
                            {{ method_field('DELETE') }}
                            <br>
                            <button type="submit" class="btn btn-danger">{{ __('panel.delete') }}</button>
                        </form>
                    @endif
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
                    @can ('view-posts', App\Post::class)
                      <th>{{ __('front.actions') }}</th>
                    @endcan
                  </tr>
                </tfoot>
              </table>
              {{$posts->links()}}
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
