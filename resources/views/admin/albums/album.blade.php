@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      Album : {{$album->title}}
      @can ('update_albums', App\Post::class)
        <a class="btn btn-primary" href="{{route('admin.albums.edit', $album->id)}}">{{ __('panel.edit') }}</a> - <a class="btn btn-warning" href="javascript:history.back()">{{ __('panel.go_back') }}</a>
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
            <input type="text" value="{{$album->title}}" class="form-control" id="title" placeholder="{{ __('panel.enter_title') }}" disabled>
          </div>

          <div class="form-group">
            <label for="meta_description">{{ __('panel.meta_description') }}</label>
            <input type="text" value="{{$album->meta_description}}" class="form-control" id="meta_description" placeholder="meta_description" disabled>
          </div>

          <div class="form-group">
            <label for="meta_keywords">{{ __('panel.meta_keywords') }}</label>
            <input type="text" value="{{$album->meta_keywords}}" class="form-control" id="meta_keywords" placeholder="meta_keywords" disabled>
          </div>

            <div class="form-group">
              <label for="image">{{ __('panel.cover_image_2') }}</label>
              <br>
              <img width="100%" height="150" src="{{asset('images/albums/'.$album->cover_image)}}" alt="{{$album->title}}">
            </div>

            <div class="form-group">
              <label for="alt">{{ __('panel.alternative_image_title') }}</label>
              <input type="text" value="{{$album->alt}}" class="form-control" id="alt" placeholder="{{ __('panel.enter_alternative_image_title') }}" disabled>
            </div>

          <div class="form-group">
            <label for="description">{{ __('front.description') }}</label>
            <textarea id="editor" class="textarea" name="description" placeholder="{{ __('panel.place_some_text_here') }}" style="width: 100%; height:150px; font-size: 14px; line-height: 18px; border: 1px solid #dddddd; padding: 10px;" disabled>{{$album->description}}</textarea>
          </div>

          <div class="row"><br>

            <div class="col-xs-12">
              <h1 class="text-center">{{ __('panel.album_photos') }} {{$album->title}}</h1>
              <div class="divider"></div><br>
            </div>

            @if(count($album->photos->where('active',1)) > 0)
              @foreach($album->photos->where('active',1) as $photo)
                <div class="col-xs-3">
                  <img src="{{ asset('images/albumphotos/'.$photo->photo) }}" width="100%" height="100px" title"{{$photo->title}}">
          </div>
          @endforeach @else
          <p class="text-center">{{ __('panel.no_published_photos') }}</p>
          @endif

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
