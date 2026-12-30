@extends('admin.layouts.app')

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>
      Venue : {{$venue->title}}
      @can ('update-venues', App\Models\Venue::class)
        <small><a class="btn btn-primary" href="{{route('owner.venues.edit', $venue->id)}}">{{ __('panel.edit') }}</a> - <a class="btn btn-warning" href="javascript:history.back()">{{ __('panel.go_back') }}</a></small>
      @endcan
    </h1>
  </section>

  <section class="content">
    <div class="box">
      <div class="box-body">
          <div class="row">
              <div class="col-xs-2 form-group">
                  <label for="active"> {{ __('panel.active') }}
                      <input type="checkbox" name="active" value="1" @if ($venue->active == 1)
                          {{'checked'}}
                          @endif>
                  </label>
              </div>
              <div class="col-xs-5 form-group">
                  <label for="price">{{ __('panel.entrance_price') }}</label>
                  <div class="input-group">
                      <input type="text" placeholder="{{ $venue->entrance }}" value="{{ $venue->entrance }}" class="form-control" id="entrance" name="entrance">
                      <span class="input-group-addon">
                  <span class="glyphicon glyphicon-euro"></span>
                </span>
                  </div>
              </div>
              <div class="col-xs-5 form-group">
                  <label for="telephone">{{ __('panel.phone') }}</label>
                  <div class="input-group">
                      <input type="text" class="form-control" id="telephone" name="telephone" placeholder="{{ $venue->telephone }}" disabled>
                      <span class="input-group-addon">
                  <span class="glyphicon glyphicon-earphone"></span>
                </span>
                  </div>
              </div>
          </div>

{{--          <div class="row">--}}
{{--              <div class="col-xs-3 form-group">--}}
{{--                  <label for="start_date">{{ __('panel.start_date') }}</label>--}}
{{--                  <div class="input-group">--}}
{{--                      <input type="date" value="{{ $venue->start_date }}" class="form-control" id="start_date" name="start_date">--}}
{{--                      <span class="input-group-addon">--}}
{{--                <span class="glyphicon glyphicon-calendar"></span>--}}
{{--              </span>--}}
{{--                  </div>--}}
{{--              </div>--}}
{{--              <div class="col-xs-3">--}}
{{--                  <div class="form-group">--}}
{{--                      <label for="start_time">{{ __('panel.start_time') }}</label>--}}
{{--                      <div class="input-group">--}}
{{--                          <input type="time" value="{{ $venue->start_time }}" class="form-control" id="start_time" name="start_time">--}}
{{--                          <span class="input-group-addon">--}}
{{--                  <span class="glyphicon glyphicon-time"></span>--}}
{{--                </span>--}}
{{--                      </div>--}}
{{--                  </div>--}}
{{--              </div>--}}
{{--              <div class="col-xs-3 form-group">--}}
{{--                  <label for="start_date">{{ __('panel.end_date') }}</label>--}}
{{--                  <div class="input-group">--}}
{{--                      <input type="date" value="{{ $venue->end_date }}" class="form-control" id="end_date" name="end_date">--}}
{{--                      <span class="input-group-addon">--}}
{{--                <span class="glyphicon glyphicon-calendar"></span>--}}
{{--              </span>--}}
{{--                  </div>--}}
{{--              </div>--}}
{{--              <div class="col-xs-3">--}}
{{--                  <div class="form-group">--}}
{{--                      <label for="end_time">{{ __('panel.end_time') }}</label>--}}
{{--                      <div class="input-group">--}}
{{--                          <input type="time" value="{{ $venue->end_time }}" class="form-control" id="end_time" name="end_time" disabled>--}}
{{--                          <span class="input-group-addon">--}}
{{--                  <span class="glyphicon glyphicon-time"></span>--}}
{{--                </span>--}}
{{--                      </div>--}}
{{--                  </div>--}}
{{--              </div>--}}
{{--          </div>--}}
          <div class="row">

              <div class="col-xs-6">
                  <div class="form-group">
                      <label for="website">{{ __('panel.website') }}</label>
                      <div class="input-group">
                          <input type="text" class="form-control" id="website" name="website" placeholder="{{ $venue->website }}">
                          <span class="input-group-addon">
                    <span class="glyphicon glyphicon-globe"></span>
                  </span>
                      </div>
                  </div>
              </div>
              <div class="col-xs-6">
                  <div class="form-group">
                      <label for="email">{{ __('panel.e_mail') }}</label>
                      <div class="input-group">
                          <input type="email" class="form-control" id="email" name="email" placeholder="{{ $venue->email }}">
                          <span class="input-group-addon">
                    <span class="glyphicon glyphicon-envelope"></span>
                  </span>
                      </div>
                  </div>
              </div>
              <div class="col-xs-6">
                  <div class="form-group">
                      <label for="facebook">Facebook</label>
                      <div class="input-group">
                          <input type="text" class="form-control" id="facebook" name="facebook" placeholder="{{$venue->facebook }}">
                          <span class="input-group-addon">
                    <span class="glyphicon glyphicon-thumbs-up"></span>
                  </span>
                      </div>
                  </div>
              </div>

              <div class="col-xs-6">
                  <div class="form-group">
                      <label for="twitter">Twitter</label>
                      <div class="input-group">
                          <input type="text" class="form-control" id="twitter" name="twitter" placeholder="{{ $venue->twitter }}">
                          <span class="input-group-addon">
                    <span class="glyphicon glyphicon-heart"></span>
                  </span>
                      </div>
                  </div>
              </div>

          </div><!--row-->

          <div class="form-group">
            <label for="title">{{ __('panel.event_organizer_name') }}</label>
            <div class="input-group">
              <input type="text" value="{{ $venue->title }}" class="form-control" name="title" id="title" placeholder="{{ __('panel.enter_name') }}" disabled>
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-home"></span>
              </span>
            </div>
          </div>

          <div class="form-group">
            <label for="meta_description">{{ __('panel.meta_description') }}</label>
            <input type="text" value="{{$venue->meta_description}}" class="form-control" id="meta_description" placeholder="meta_description" disabled>
          </div>

          <div class="form-group">
            <label for="meta_keywords">{{ __('panel.meta_keywords') }}</label>
            <input type="text" value="{{$venue->meta_keywords}}" class="form-control" id="meta_keywords" placeholder="meta_keywords" disabled>
          </div>

        <div class="row">
          <div class="col-xs-12">
            <div class="form-group">
              <label for="description">{{ __('front.description') }}</label>
              <div class="input-group">
                <textarea name="description" placeholder="{{ __('front.description') }}" id="description" class="form-control" rows="5" required>{{ $venue->description }}</textarea>
                <span class="input-group-addon">
                  <span class="glyphicon glyphicon-info-sign"></span>
                </span>
              </div>
            </div>
          </div>
        </div>
          <div class="row">
              <div class="col-xs-3 form-group">
                  <label for="header">{{ __('panel.header_2') }}</label>
                  <div class="input-group">
                      <img width="100%" height="200px" src="{{ asset($venue->header) }}" alt="{{ $venue->title }}">
                  </div>
              </div>

              <div class="col-xs-3">
                  <div class="form-group">
                      <label for="logo">{{ __('front.logo') }}</label>
                      <div class="input-group">
                          <img width="100%" height="200px" src="{{ asset($venue->logo) }}" alt="{{ $venue->title }}">
                      </div>
                  </div>
              </div>
              <div class="col-xs-3">
                  <div class="form-group">
                      <label for="image1">{{ __('panel.homepage_image_2') }}</label>
                      <div class="input-group">
                          <img width="100%" height="200px" src="{{ asset($venue->image1) }}" alt="{{ $venue->title }}">
                      </div>
                  </div>
              </div>
              <div class="col-xs-3">
                  <div class="form-group">
                      <label for="image2">{{ __('panel.association_list_image') }}</label>
                      <div class="input-group">
                          <img width="100%" height="200px" src="{{ asset($venue->image2)}}" alt="{{ $venue->title }}">
                      </div>
                  </div>
              </div>
              <div class="col-xs-3">
                  <div class="form-group">
                      <label for="image3">{{ __('panel.page_images') }}</label>
                      <div class="input-group">
                          <img width="100%" height="200px" src="{{ asset($venue->image3) }}" alt="{{ $venue->title }}">
                      </div>
                  </div>
              </div>
              @if($venue->images)
                  <div class="container-fluid">
                      <div class="row">
                          <div class="col-xs-12">
                              <label for="image3"> <h1>{{__('front.other_images')}}</h1></label>
                          </div>
                          @foreach($venue->images as $upload)
                              <div class="col-xs-1 col-md-3">
                                  <a href="{{ asset($upload->path) }}" data-lightbox="accommodation-images">
                                      <img width="100%" height="100%" src="{{ asset($upload->path) }}" alt="{{$upload->id}}">
                                  </a>
                              </div>
                          @endforeach
                          @else
                              No images available
                      </div>
                  </div>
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
