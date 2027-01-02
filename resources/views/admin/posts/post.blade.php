@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      Post : {{$post->title}}
      @can ('update-posts', App\Models\Post::class)
        <small>@if ((int) $post->user_id === (int) auth()->id())<a class="btn btn-primary" href="{{route('admin.posts.edit', $post->id)}}">{{ __('panel.edit') }}</a> - @endif <a class="btn btn-warning" href="javascript:history.back()">{{ __('panel.go_back') }}</a></small>
      @endcan
    </h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
        <div class="box-body">
          <div class="form-group">
            <label for="title">{{ __('front.title') }}</label>
            <input type="text" value="{{$post->title}}" class="form-control" id="title" placeholder="{{ __('panel.enter_title') }}" disabled>
          </div>
          <div class="form-group">
            <label for="title">{{ __('panel.meta_description') }}</label>
            <input type="text" value="{{$post->meta_description}}" class="form-control" id="meta_description" disabled>
          </div>
          <div class="form-group">
            <label for="title">{{ __('panel.meta_keywords') }}</label>
            <input type="text" value="{{$post->meta_keywords}}" class="form-control" id="meta_keywords" disabled>
          </div>
          <div class="checkbox">
            <label>
              <input type="checkbox" name="active" value="{{$post->active?1 == 'checked':''}}" @if ($post->active == 1)
                {{'checked'}}
              @endif> {{ __('panel.active') }}
            </label>
          </div>
          <div class="row">
            <div class="form-group col-xs-6">
              <label for="category">{{ __('front.category') }}</label>
              <div class="form-control" name="category" id="category" disabled>
                @if( ! empty($post->category)){{ $post->category->name }}
                    @else Null
                @endif
              </div>
            </div>
            <div class="form-group col-xs-6">
              <label for="image">{{ __('panel.image') }}</label>
              <br>
              <img width="150" height="150" src="{{asset('images/posts/'.$post->image)}}" alt="{{$post->title}}">
            </div>
          </div>

          <div class="form-group">
            <label for="description">{{ __('front.description') }}</label>
            <textarea id="editor" class="textarea" name="description" placeholder="{{ __('panel.place_some_text_here') }}" style="width: 100%; height:150px; font-size: 14px; line-height: 18px; border: 1px solid #dddddd; padding: 10px;" disabled>{{$post->description}}</textarea>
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
