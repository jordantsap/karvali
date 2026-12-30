@extends('admin.layouts.app')

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>
      {{ __('panel.edit_venue') }}<small>{{$venue->title}}</small>
      <a class="btn btn-warning" href="javascript:history.back()">{{ __('panel.go_back') }}</a>
    </h1>
  </section>

  <section class="content">

    <div class="box">
      <form action="{{ route('owner.venues.update', $venue->id) }}" method="post" role="form" enctype="multipart/form-data">
        <input type="hidden" name="_method" value="PUT">
        {{ csrf_field() }}
        <div class="box-body">

            <div class="row">
              <div class="col-xs-2 form-group">
                <label for="active">{{__('form.published')}}</label>
                  &nbsp<input type="checkbox" name="active" value="1" @if ($venue->active == 1)
                    {{'checked'}}
                  @endif>
                </label>
              </div>
              <div class="col-xs-5 form-group{{ $errors->has('entrance') ? ' has-error' : '' }}">
                <label for="entrance">{{__('form.entranceprice')}}</label>
                @if ($errors->has('entrance'))
                  <strong class="text-danger">{{ $errors->first('entrance') }}</strong>
                @endif
                <div class="input-group">
                  <input type="text" value="{{ $venue->entrance }}" class="form-control" id="entrance" name="entrance" placeholder="{{__('form.entranceprice')}}" required>
                  <span class="input-group-addon">
                    <span class="glyphicon glyphicon-euro"></span>
                  </span>
                </div>
              </div>
              <div class="col-xs-5 form-group{{ $errors->has('telephone') ? ' has-error' : '' }}">
                <label for="telephone">{{__('form.telephone')}}</label>
                @if ($errors->has('telephone'))
                  <strong class="text-danger">{{ $errors->first('telephone') }}</strong>
                @endif
                <div class="input-group">
                  <input type="text" value="{{ $venue->telephone }}" class="form-control" id="telephone" name="telephone" placeholder="{{__('form.telephone')}}" required>
                  <span class="input-group-addon">
                    <span class="glyphicon glyphicon-earphone"></span>
                  </span>
                </div>
              </div>
            </div>

{{--          <div class="row">--}}
{{--            <div class="col-xs-3 form-group{{ $errors->has('start_date') ? ' has-error' : '' }}">--}}
{{--              <label for="start_date">{{__('form.startdate')}}</label>--}}
{{--              @if ($errors->has('start_date'))--}}
{{--                <strong class="text-danger">{{ $errors->first('start_date') }}</strong>--}}
{{--              @endif--}}
{{--              <div class="input-group">--}}
{{--                <input type="date" value="{{ $venue->start_date }}" class="form-control" id="start_date" name="start_date" placeholder="{{ __('panel.event_date') }}" required>--}}
{{--                <span class="input-group-addon">--}}
{{--                  <span class="glyphicon glyphicon-calendar"></span>--}}
{{--                </span>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--            <div class="col-xs-3">--}}
{{--              <div class="form-group{{ $errors->has('start_time') ? ' has-error' : '' }}">--}}
{{--                <label for="start_time">{{__('form.starttime')}}</label>--}}
{{--                @if ($errors->has('start_time'))--}}
{{--                  <strong class="text-danger">{{ $errors->first('start_time') }}</strong>--}}
{{--                @endif--}}
{{--                <div class="input-group">--}}
{{--                  <input type="time" value="{{ $venue->start_time }}" class="form-control" id="start_time" name="start_time" placeholder="" required>--}}
{{--                  <span class="input-group-addon">--}}
{{--                    <span class="glyphicon glyphicon-time"></span>--}}
{{--                  </span>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--            <div class="col-xs-3 form-group{{ $errors->has('end_date') ? ' has-error' : '' }}">--}}
{{--              <label for="start_date">{{__('form.enddate')}}</label>--}}
{{--              @if ($errors->has('end_date'))--}}
{{--                <strong class="text-danger">{{ $errors->first('end_date') }}</strong>--}}
{{--              @endif--}}
{{--              <div class="input-group">--}}
{{--                <input type="date" value="{{ $venue->end_date }}" class="form-control" id="end_date" name="end_date" placeholder="{{ __('panel.end_date') }}" required>--}}
{{--                <span class="input-group-addon">--}}
{{--                  <span class="glyphicon glyphicon-calendar"></span>--}}
{{--                </span>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--            <div class="col-xs-3">--}}
{{--              <div class="form-group{{ $errors->has('end_time') ? ' has-error' : '' }}">--}}
{{--                <label for="end_time">{{__('form.endtime')}}</label>--}}
{{--                @if ($errors->has('end_time'))--}}
{{--                  <strong class="text-danger">{{ $errors->first('end_time') }}</strong>--}}
{{--                @endif--}}
{{--                <div class="input-group">--}}
{{--                  <input type="time" value="{{ $venue->end_time }}" class="form-control" id="end_time" name="end_time" placeholder="" required>--}}
{{--                  <span class="input-group-addon">--}}
{{--                    <span class="glyphicon glyphicon-time"></span>--}}
{{--                  </span>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </div>--}}


            <div class="row">

                <div class="col-xs-6">
                    <div class="form-group{{ $errors->has('website') ? ' has-error' : '' }}">
                        <label for="website">{{__('form.website')}}</label>
                        @if ($errors->has('website'))
                            <strong class="text-danger">{{ $errors->first('website') }}</strong>
                        @endif
                        <div class="input-group">
                            <input type="text" value="{{ $venue->website }}" class="form-control" id="website" name="website" placeholder="{{ __('panel.website') }}">
                            <span class="input-group-addon">
                      <span class="glyphicon glyphicon-globe"></span>
                    </span>
                        </div>
                    </div>
                </div>
                <div class="col-xs-6">
                    <div class="form-group{{ $errors->has('email') ? ' has-error' : '' }}">
                        <label for="email">{{ __('panel.e_mail') }}</label>
                        @if ($errors->has('email'))
                            <strong class="text-danger">{{ $errors->first('email') }}</strong>
                        @endif
                        <div class="input-group">
                            <input type="email" value="{{ $venue->email }}" class="form-control" id="email" name="email" placeholder="{{ __('panel.e_mail') }}">
                            <span class="input-group-addon">
                      <span class="glyphicon glyphicon-envelope"></span>
                    </span>
                        </div>
                    </div>
                </div>
                <div class="col-xs-6">
                    <div class="form-group{{ $errors->has('facebook') ? ' has-error' : '' }}">
                        <label for="facebook">{{ __('panel.facebook_link') }}</label>
                        @if ($errors->has('facebook'))
                            <strong class="text-danger">{{ $errors->first('facebook') }}</strong>
                        @endif
                        <div class="input-group">
                            <input type="text" value="{{$venue->facebook }}" class="form-control" id="facebook" name="facebook" placeholder="facebook">
                            <span class="input-group-addon">
                      <span class="glyphicon glyphicon-thumbs-up"></span>
                    </span>
                        </div>
                    </div>
                </div>

                <div class="col-xs-6">
                    <div class="form-group{{ $errors->has('twitter') ? ' has-error' : '' }}">
                        <label for="twitter">{{ __('panel.twitter_link') }}</label>
                        @if ($errors->has('twitter'))
                            <strong class="text-danger">{{ $errors->first('twitter') }}</strong>
                        @endif
                        <div class="input-group">
                            <input type="text" value="{{ $venue->twitter }}" class="form-control" id="twitter" name="twitter" placeholder="Twitter">
                            <span class="input-group-addon">
                      <span class="glyphicon glyphicon-heart"></span>
                    </span>
                        </div>
                    </div>
                </div>

            </div>
            <hr>
            @foreach(config('translatable.locales') as $locale => $lang)

                <div class="row">
                    <div class="col-xs-6">
                        <div class="form-group{{ $errors->has('title') ? ' has-error' : '' }}">
                            <label for="title">{{__('form.title')}} - ({{$lang}})</label>
                            @if ($errors->has('title'))
                                <strong class="text-danger">{{ $errors->first('title') }}</strong>
                            @endif
                            <div class="input-group">
                                <input type="text" value="{{ $venue->title }}" class="form-control" name="{{$locale}}[title]" id="title" placeholder="{{ __('panel.enter_name') }}" required>
                                <span class="input-group-addon">
                  <span class="glyphicon glyphicon-home"></span>
                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-xs-6">
                        <div class="form-group{{ $errors->has('manager') ? ' has-error' : '' }}">
                            <label for="manager">Ονομα Υπεύθυνου - ({{$lang}})</label>
                            @if ($errors->has('manager'))
                                <strong class="text-danger">{{ $errors->first('manager') }}</strong>
                            @endif
                            <div class="input-group">
                                <input type="text" value="{{ $venue->manager }}" class="form-control" name="{{$locale}}[manager]" id="manager" placeholder="{{ __('panel.enter_name') }}" required>
                                <span class="input-group-addon">
                  <span class="glyphicon glyphicon-home"></span>
                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xs-6">
                        <div class="form-group{{ $errors->has('meta_description') ? ' has-error' : '' }}">
                            <label for="meta_description">{{ __('panel.meta_description_4') }}{{$lang}})</label>
                            @if ($errors->has('meta_description'))
                                <strong class="text-danger">{{ $errors->first('meta_description') }}</strong>
                            @endif
                            <div class="input-group">
                                <input type="text" value="{{ $venue->meta_description }}" class="form-control" name="{{$locale}}[meta_description]" id="meta_description" placeholder="meta_description" required>
                                <span class="input-group-addon">
                  <span class="glyphicon glyphicon-home"></span>
                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-xs-6">
                        <div class="form-group{{ $errors->has('meta_keywords') ? ' has-error' : '' }}">
                            <label for="meta_keywords">{{ __('panel.meta_keywords') }} - ({{$lang}})</label>
                            @if ($errors->has('meta_keywords'))
                                <strong class="text-danger">{{ $errors->first('meta_keywords') }}</strong>
                            @endif
                            <div class="input-group">
                                <input type="text" value="{{ $venue->meta_keywords }}" class="form-control" name="{{$locale}}[meta_keywords]" id="meta_keywords" placeholder="meta_keywords" required>
                                <span class="input-group-addon">
                  <span class="glyphicon glyphicon-home"></span>
                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xs-12">
                        <div class="form-group{{ $errors->has('description') ? ' has-error' : '' }}">
                            <label for="description">{{__('form.description'). ' - '. $lang}}</label>
                            @if ($errors->has('description'))
                                <strong class="text-danger">{{ $errors->first('description') }}</strong>
                            @endif
                            <div class="input-group">
                                <textarea name="{{$locale}}[description]" placeholder="{{ __('front.description') }}" id="description" class="form-control" rows="5" required>{{ $venue->description }}</textarea>
                                <span class="input-group-addon">
                    <span class="glyphicon glyphicon-info-sign"></span>
                  </span>
                            </div>
                        </div>
                    </div>
                </div>

                <hr>

            @endforeach<!--row-->

            <div class="row">
                <div class="col-xs-3 form-group{{ $errors->has('header') ? ' has-error' : '' }}">
                    <label for="header">{{ __('panel.header') }}</label>
                    @if ($errors->has('header'))
                        <strong class="text-danger">{{ $errors->first('header') }}</strong>                @endif
                    <div class="input-group">
                        <input type="file" value="{{ asset($venue->header) }}" name="header" id="header">
                        <p class="help-block">{{ __('panel.all_image_types_are_allowed') }}
                            <img id="headerPreview" src="#" alt="{{ __('panel.header_preview') }}" style="display: none; max-width: 300px;"></p>
                    </div>
                </div>


                <div class="col-xs-3">
                    <div class="form-group{{ $errors->has('logo') ? ' has-error' : '' }}">
                        <label for="logo">{{ __('front.logo') }}</label>
                        @if ($errors->has('logo'))
                            <strong class="text-danger">{{ $errors->first('logo') }}</strong>                @endif
                        <div class="input-group">
                            <input type="file" value="{{ asset('images/venues/',$venue->logo) }}" id="logo" name="logo">
                            <p class="help-block">{{ __('panel.all_image_types_are_allowed') }}
                                <img id="logoPreview" src="#" alt="{{ __('panel.logo_preview') }}" style="display: none; max-width: 300px;"></p>
                        </div>
                    </div>
                </div>
                <div class="col-xs-3">
                    <div class="form-group{{ $errors->has('image1') ? ' has-error' : '' }}">
                        <label for="image1">{{ __('panel.homepage_image_2') }}</label>
                        @if ($errors->has('image1'))
                            <strong class="text-danger">{{ $errors->first('image1') }}</strong>                @endif
                        <div class="input-group">
                            <input type="file" value="{{ asset('images/venues/',$venue->image1) }}" id="image1" name="image1">
                            <p class="help-block">{{ __('panel.all_image_types_are_allowed') }}
                                <img id="image1Preview" src="#" alt="{{ __('panel.image_preview_1') }}" style="display: none; max-width: 300px;">
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-xs-3">
                    <div class="form-group{{ $errors->has('image2') ? ' has-error' : '' }}">
                        <label for="image2">{{ __('panel.association_list_image') }}</label>
                        @if ($errors->has('image2'))
                            <strong class="text-danger">{{ $errors->first('image2') }}</strong>                @endif
                        <div class="input-group">
                            <input type="file" value="{{ asset('images/venues/',$venue->image2) }}" id="image2" name="image2">
                            <p class="help-block">{{ __('panel.all_image_types_are_allowed') }}
                                <img id="image2Preview" src="#" alt="{{ __('panel.image_preview_2') }}" style="display: none; max-width: 300px;"></p>
                        </div>
                    </div>
                </div>
                <div class="col-xs-3">
                    <div class="form-group{{ $errors->has('image3') ? ' has-error' : '' }}">
                        <label for="image3">{{ __('panel.page_images') }}</label>
                        @if ($errors->has('image3'))
                            <strong class="text-danger">{{ $errors->first('image3') }}</strong>                @endif
                        <div class="input-group">
                            <input type="file" value="{{ asset('images/venues/',$venue->image3) }}" id="image3" name="image3">
                            <p class="help-block">{{ __('panel.all_image_types_are_allowed') }}
                                <img id="image3Preview" src="#" alt="{{ __('panel.image_preview_3') }}" style="display: none; max-width: 300px;"></p>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xs-4 col-lg-offset-4">
                        <div class="form-group{{ $errors->has('imgfile') ? ' has-error' : '' }}">
                            <label for="imgfile">{{__('panel.general_images')}}</label>
                            @if ($errors->has('imgfile'))
                                <strong class="text-danger">{{ $errors->first('imgfile') }}</strong>
                            @endif
                            <div>
                                @if ( old('imgfile'))
                                    <input type="file" name="imgfile[]" id="imgfile" value="{{old('imgfile')}}" multiple>
                                @endif
                                <input type="file" name="imgfile[]" id="imgfile" multiple>
                            </div>
                            <p class="help-block">
                            {{__('You can only select up to 5 files.')}}
                            <div id="imgfilePreviewContainer">
                                {{__('panel.preview')}}
                            </div>

                            </p>
                        </div>

                    </div>

                </div>
            </div>
          <div class="row">
            <div class="col-xs-6">
              <button type="submit" class="btn btn-primary btn-block">{{ __('front.submit') }}</button>
            </div>
            <div class="col-xs-6">
              <a class="btn btn-default btn-block" href="javascript:history.back()">{{ __('panel.go_back') }}</a>
            </div>
          </div>
        </div>
      </form>
    </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
