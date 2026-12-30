@extends('admin.layouts.app')

@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <h1>
                {{ __('panel.new_venue') }}
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">

            <!-- Default box -->
            <div class="box">
                <form method="post" action="{{ route('owner.venues.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="box-body">

                        <div class="row">
                            <div class="col-xs-2 form-group">
                                <label for="active"> {{ __('panel.active_nbsp') }}<input type="checkbox" name="active" value="1" class="minimal">
                                </label>
                            </div>

                            <div class="col-xs-3 form-group">
                                <label for="telephone">{{ __('panel.phone') }}</label>
                                <input type="text" value="{{ old('telephone') }}" name="telephone" class="form-control" id="telephone" placeholder="{{ __('panel.business_phone') }}" >
                            </div>
                            <div class="col-xs-3 form-group">
                                <label for="entrance">{{__('form.entranceprice')}}</label>
                                <div class="input-group">
                                    <input type="text" value="{{ old('entrance') }}" class="form-control" id="entrance" name="entrance" placeholder="{{__('form.entranceprice')}}" required>
                                    <span class="input-group-addon">
                    <span class="glyphicon glyphicon-euro"></span>
                  </span>
                                </div>
                            </div>
                            <div class="col-xs-3 text-center{{ $errors->has('days') ? ' has-error' : '' }}">
                                <label for="days" class="bold">{{ __('panel.working_days') }}</label>
                                @if ($errors->has('days'))
                                    <strong class="text-danger">{{ $errors->first('days') }}</strong>
                                @endif
                                <br>
                                <label class="checkbox-inline">
                                    <input type="checkbox" multiple name="days[]" value="Weekdays" {{ old('days') == 'Weekdays' ? 'checked' : ''}}> {{ __('panel.weekdays_2') }}
                                </label>
                                <label class="checkbox-inline">
                                    <input type="checkbox" multiple name="days[]" value="Saturday" {{ old('days') == 'Suturday' ? 'checked' : ''}}> {{ __('panel.saturday') }}
                                </label>
                                <label class="checkbox-inline">
                                    <input type="checkbox" multiple name="days[]" value="Sunday" {{ old('days') == 'Sunday' ? 'checked' : ''}}> {{ __('panel.sunday') }}
                                </label>
                            </div>

                        </div>

{{--                        <div class="row">--}}

{{--                            <div class="col-xs-2 form-group{{ $errors->has('start_time') ? ' has-error' : '' }}">--}}
{{--                                <label for="start_time">{{__('panel.start_time_2')}}</label>--}}
{{--                                @if ($errors->has('start_time'))--}}
{{--                                    <strong class="text-danger">{{ $errors->first('start_time') }}</strong>--}}
{{--                                @endif--}}
{{--                                <div class="input-group">--}}
{{--                                    <input type="time" class="form-control" value="{{ old('start_time') }}" id="start_time" name="start_time" placeholder="" >--}}

{{--                                </div>--}}
{{--                            </div>--}}

{{--                            <div class="col-xs-2 form-group{{ $errors->has('end_time') ? ' has-error' : '' }}">--}}
{{--                                <label for="end_time">{{ __('panel.end_time') }}</label>--}}
{{--                                @if ($errors->has('end_time'))--}}
{{--                                    <strong class="text-danger">{{ $errors->first('end_time') }}</strong>--}}
{{--                                @endif--}}
{{--                                <div class="input-group">--}}
{{--                                    <input type="time" class="form-control" value="{{ old('end_time') }}" id="end_time" name="end_time" placeholder="" >--}}

{{--                                </div>--}}
{{--                            </div>--}}
{{--                            <div class="col-xs-2 form-group{{ $errors->has('start_date') ? ' has-error' : '' }}">--}}
{{--                                <label for="start_date">{{__('panel.start_date_3')}}</label>--}}
{{--                                @if ($errors->has('start_date'))--}}
{{--                                    <strong class="text-danger">{{ $errors->first('start_date') }}</strong>--}}
{{--                                @endif--}}
{{--                                <div class="input-group">--}}
{{--                                    <input type="date" class="form-control" value="{{ old('start_date') }}" id="start_date" name="start_date" placeholder="" >--}}

{{--                                </div>--}}
{{--                            </div>--}}

{{--                            <div class="col-xs-2 form-group{{ $errors->has('end_date') ? ' has-error' : '' }}">--}}
{{--                                <label for="end_date">{{ __('panel.end_date') }}</label>--}}
{{--                                @if ($errors->has('end_date'))--}}
{{--                                    <strong class="text-danger">{{ $errors->first('end_date') }}</strong>--}}
{{--                                @endif--}}
{{--                                <div class="input-group">--}}
{{--                                    <input type="date" class="form-control" value="{{ old('end_date') }}" id="end_date" name="end_date" placeholder="" >--}}

{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}

                        <div class="row">
                            <div class="col-xs-3 form-group{{ $errors->has('website') ? ' has-error' : '' }}">
                                <label for="website">{{ __('panel.website') }}</label>
                                @if ($errors->has('website'))
                                    <strong class="text-danger">{{ $errors->first('website') }}</strong>
                                @endif
                                <div class="input-group">
                                    <input type="text" class="form-control" value="{{ old('website') }}" id="website" name="website"
                                           placeholder="{{ __('panel.website') }}">
                                    <span class="input-group-addon">
                        <span class="glyphicon glyphicon-globe"></span>
                      </span>
                                </div>
                            </div>

                            <div class="col-xs-3 form-group{{ $errors->has('email') ? ' has-error' : '' }}">
                                <label for="email">{{ __('panel.e_mail') }}</label>
                                @if ($errors->has('email'))
                                    <strong class="text-danger">{{ $errors->first('email') }}</strong>
                                @endif
                                <div class="input-group">
                                    <input type="text" value="{{ old('email') }}" class="form-control" id="email" name="email" placeholder="{{ __('panel.e_mail') }}" >
                                    <span class="input-group-addon">
                        <span class="glyphicon glyphicon-envelope"></span>
                      </span>
                                </div>
                            </div>
{{--                        </div>--}}

{{--                        <div class="row">--}}
                            <div class="col-xs-3 form-group{{ $errors->has('facebook') ? ' has-error' : '' }}">
                                <label for="facebook">Facebook</label>
                                @if ($errors->has('facebook'))
                                    <strong class="text-danger">{{ $errors->first('facebook') }}</strong>
                                @endif
                                <div class="input-group">
                                    <input type="text" class="form-control" value="{{ old('facebook') }}" id="facebook" name="facebook"
                                           placeholder="facebook">
                                    <span class="input-group-addon">
                        <span class="glyphicon glyphicon-thumbs-up"></span>
                      </span>
                                </div>
                            </div>
                            <div class="col-xs-3 form-group{{ $errors->has('twitter') ? ' has-error' : '' }}">
                                <label for="twitter">Twitter</label>
                                @if ($errors->has('twitter'))
                                    <strong class="text-danger">{{ $errors->first('twitter') }}</strong>
                                @endif
                                <div class="input-group">
                                    <input type="text" class="form-control" value="{{ old('twitter') }}" id="twitter" name="twitter"
                                           placeholder="Twitter">
                                    <span class="input-group-addon">
                        <span class="glyphicon glyphicon-heart"></span>
                      </span>
                                </div>
                            </div>
                        </div>

                        <div class="col-xs-12 text-center">
                            <h3>{{__('form.langinputs')}}</h3>
                            <hr>
                        </div>

                        @foreach(config('translatable.locales') as $locale => $lang)

                            <div class="row">
                                <div class="col-xs-8 form-group">
                                    <label for="title">{{ __('front.title') }} ({{$lang}})</label>
                                    <input type="text" value="{{ old('title') }}" name="{{$locale}}[title]" class="form-control" id="title" placeholder="{{ __('panel.enter_title') }}" >
                                </div>

                                <div class="col-xs-4 form-group{{ $errors->has('manager') ? ' has-error' : '' }}">
                                    <label for="manager">{{ __('panel.manager_name') }} - ({{$lang}})</label>
                                    @if ($errors->has('manager'))
                                        <strong class="text-danger">{{ $errors->first('manager') }}</strong>
                                    @endif
                                    <div class="input-group">
                                        <input type="text" class="form-control" value="{{ old('manager') }}" id="manager" name="{{$locale}}[manager]" placeholder="{{ __('panel.manager_name') }}" >
                                        <span class="input-group-addon">
                    <span class="glyphicon glyphicon-user"></span>
                  </span>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('meta_description') ? ' has-error' : '' }}">
                                <label for="meta_description">{{ __('panel.meta_description_4') }}{{$lang}})</label>
                                @if ($errors->has('meta_description'))
                                    <strong class="text-danger">{{ $errors->first('meta_description') }}</strong>
                                @endif
                                <div class="input-group">
                                    <input type="text" class="form-control" value="{{ old('meta_description') }}" id="manager" name="{{$locale}}[meta_description]" placeholder="{{ __('panel.meta_description') }}" >
                                    <span class="input-group-addon">
                <span class="glyphicon glyphicon-user"></span>
              </span>
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('meta_keywords') ? ' has-error' : '' }}">
                                <label for="meta_keywords">{{ __('panel.meta_keywords') }} - ({{$lang}})</label>
                                @if ($errors->has('meta_keywords'))
                                    <strong class="text-danger">{{ $errors->first('meta_keywords') }}</strong>
                                @endif
                                <div class="input-group">
                                    <input type="text" class="form-control" value="{{ old('meta_keywords') }}" id="meta_keywords" name="{{$locale}}[meta_keywords]" placeholder="{{ __('panel.meta_keywords_comma_separated') }}" >
                                    <span class="input-group-addon">
                <span class="glyphicon glyphicon-user"></span>
              </span>
                                </div>

                            </div>
                                <div class="form-group">
                                    <label for="description">Description - ({{$lang}})</label>
                                    <textarea class="textarea" name="{{$locale}}[description]" placeholder="{{ __('panel.place_some_text_here') }}" style="width: 100%; height:150px; font-size: 14px; line-height: 18px; border: 1px solid #dddddd; padding: 10px;" >{{old('description')}}</textarea>
                                </div>

                        @endforeach


                        <div class="col-xs-12 text-center">
                            <h3>{{__('form.imginputs')}}</h3>
                            <hr>
                        </div>

                        <div class="form-group{{ $errors->has('header') ? ' has-error' : '' }}">
                            <label for="header">{{ __('panel.header') }}</label>
                            @if ($errors->has('header'))
                                <strong class="text-danger">{{ $errors->first('header') }}</strong>
                            @endif
                            <div class="input-group">
                                @if ( old('header'))
                                    <img src="{{ old('header') }}" alt="">
                                @endif
                                <input type="file" id="header" name="header" value="{{ old('header') }}" >
                                <p class="help-block">
                                    <img id="headerPreview" src="#" alt="{{ __('panel.image_preview_3') }}" style="display: none; max-width: 300px;">
                                </p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-xs-3 form-group{{ $errors->has('logo') ? ' has-error' : '' }}">
                                <label for="logo">{{ __('front.logo') }}</label>
                                @if ($errors->has('logo'))
                                    <strong class="text-danger">{{ $errors->first('logo') }}</strong>
                                @endif
                                <div class="input-group">
                                    @if ( old('logo'))
                                        <img src="{{ old('logo') }}" alt="">
                                    @endif
                                    <input type="file" name="logo" id="logo" value="{{ old('logo') }}" >
                                    <p class="help-block">
                                        <img id="logoPreview" src="#" alt="{{ __('panel.image_preview_3') }}" style="display: none; max-width: 300px;">
                                    </p>
                                </div>
                            </div>
                            <div class="col-xs-3 form-group{{ $errors->has('image1') ? ' has-error' : '' }}">
                                <label for="image1">{{ __('panel.homepage_image') }}</label>
                                @if ($errors->has('image1'))
                                    <strong class="text-danger">{{ $errors->first('image1') }}</strong>
                                @endif
                                <div class="input-group">
                                    @if ( old('image1'))
                                        <img src="{{ old('image1') }}" alt="">
                                    @endif
                                    <input type="file" name="image1" id="image1" value="{{ old('image1') }}" >
                                    <p class="help-block">
                                        <img id="image1Preview" src="#" alt="{{ __('panel.image_preview_3') }}" style="display: none; max-width: 300px;">
                                    </p>
                                </div>
                            </div>
                            <div class="col-xs-3 form-group{{ $errors->has('image2') ? ' has-error' : '' }}">
                                <label for="image2">{{ __('panel.listings_list_image') }}</label>
                                @if ($errors->has('image2'))
                                    <strong class="text-danger">{{ $errors->first('image2') }}</strong>
                                @endif
                                <div class="col-xs-3 input-group">
                                    @if ( old('image2'))
                                        <img src="{{ old('image2') }}" alt="">
                                    @endif
                                    <input type="file" id="image2" name="image2" value="{{ old('image2') }}" >
                                    <p class="help-block">
                                        <img id="image2Preview" src="#" alt="{{ __('panel.image_preview_3') }}" style="display: none; max-width: 300px;">
                                    </p>
                                </div>
                            </div>
                            <div class="col-xs-3 form-group{{ $errors->has('image3') ? ' has-error' : '' }}">
                                <label for="image3">{{ __('panel.store_page_images') }}</label>
                                @if ($errors->has('image3'))
                                    <strong class="text-danger">{{ $errors->first('image3') }}</strong>
                                @endif
                                <div class="input-group">
                                    @if ( old('image3'))
                                        <img src="{{ old('image3') }}" alt="">
                                    @endif
                                    <input type="file" name="image3" id="image3" value="{{ old('image3') }}">
                                    <p class="help-block">
                                        <img id="image3Preview" src="#" alt="{{ __('panel.image_preview_3') }}" style="display: none; max-width: 300px;">
                                    </p>
                                </div>
                            </div>
                            <div class="col-xs-4 col-lg-offset-4">
                                <div class="form-group{{ $errors->has('imgfile') ? ' has-error' : '' }}">
                                    <label for="imgfile">{{__('panel.general_images')}}</label>
                                    @if ($errors->has('imgfile'))
                                        <strong class="text-danger">{{ $errors->first('imgfile') }}</strong>
                                    @endif
                                    <div>
                                        {{--                                            @if ( old('imgfile'))--}}
                                        {{--                                                <input type="file" name="imgfile[]" id="imgfile" multiple>--}}
                                        {{--                                            @endif--}}
                                        <input type="file" name="imgfile[]" id="imgfile" multiple>
                                    </div>
                                    <p class="help-block">
                                    <div id="imgfilePreviewContainer">
                                        {{__('panel.preview')}}
                                    </div>

                                    </p>
                                </div>

                            </div>
                        </div>
                    </div>
                    <!-- /.box-body -->

                    <div class="box-footer">
                        <button type="submit" class="btn btn-primary">{{ __('front.submit') }}</button>
                    </div>
                </form>
            </div>
            <!-- /.box -->

        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->
@endsection
