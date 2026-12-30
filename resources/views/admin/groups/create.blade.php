@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      {{ __('panel.new_group') }}
      {{-- <small>{{ __('panel.it_all_starts_here') }}</small> --}}
    </h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
      <form action="{{ route('owner.groups.store') }}" method="post" role="form" enctype="multipart/form-data">
          {{ csrf_field() }}
          <div class="box-body">

              <div class="col-xs-2 form-group">
                  <label for="active">{{ __('panel.publish_nbsp') }}<input type="checkbox" name="active" value="1" class="minimal">
                  </label>
              </div>

              <div class="col-xs-3">
                  <div class="form-group{{ $errors->has('group_type') ? ' has-error' : '' }}">
                      <label for="group_type">{{ __('panel.group_category') }}</label>
                      @if ($errors->has('group_type'))
                          <strong class="text-danger">{{ $errors->first('group_type') }}</strong>
                      @endif
                      <div class="input-group">
                          <select name="group_type" id="group_type" class="form-control" >
                              <option value="">{{ __('panel.select_type') }}</option>
                              @foreach ($grouptypes as $grouptype)
                                  <option value="{{ $grouptype->id }}">{{ $grouptype->title }}</option>
                              @endforeach
                          </select>
                          <span class="input-group-addon">
                    <span class="glyphicon glyphicon-list"></span>
                  </span>
                      </div>
                  </div>
              </div>
              <div class="col-xs-3">
                  <div class="form-group{{ $errors->has('telephone') ? ' has-error' : '' }}">
                      <label for="telephone">{{ __('panel.phone') }}</label>
                      @if ($errors->has('telephone'))
                          <strong class="text-danger">{{ $errors->first('telephone') }}</strong>
                      @endif
                      <div class="input-group">
                          <input type="text" class="form-control" id="telephone" name="telephone" placeholder="{{ __('panel.mobile_or_landline') }}" >
                          <span class="input-group-addon">
                      <span class="glyphicon glyphicon-earphone"></span>
                    </span>
                      </div>
                  </div>
              </div>

              <div class="row">
                  <div class="col-xs-6">
                      <div class="form-group{{ $errors->has('website') ? ' has-error' : '' }}">
                          <label for="website">{{ __('panel.website') }}</label>
                          @if ($errors->has('website'))
                              <strong class="text-danger">{{ $errors->first('website') }}</strong>
                          @endif
                          <div class="input-group">
                              <input type="text" class="form-control" id="website" name="website" placeholder="{{ __('panel.website') }}">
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
                              <input type="text" class="form-control" id="email" name="email" placeholder="{{ __('panel.e_mail') }}" >
                              <span class="input-group-addon">
                        <span class="glyphicon glyphicon-envelope"></span>
                      </span>
                          </div>
                      </div>
                  </div>
              </div>

              <div class="row">
                  <div class="col-xs-6">
                      <div class="form-group{{ $errors->has('facebook') ? ' has-error' : '' }}">
                          <label for="facebook">Facebook</label>
                          @if ($errors->has('facebook'))
                              <strong class="text-danger">{{ $errors->first('facebook') }}</strong>
                          @endif
                          <div class="input-group">
                              <input type="text" class="form-control" name="facebook" id="facebook" value=""
                                     placeholder="{{ __('panel.facebook_url') }}">
                              <span class="input-group-addon">
                        <span class="glyphicon glyphicon-thumbs-up"></span>
                      </span>
                          </div>
                      </div>
                  </div>
                  <div class="col-xs-6">
                      <div class="form-group{{ $errors->has('twitter') ? ' has-error' : '' }}">
                          <label for="twitter">Twitter</label>
                          @if ($errors->has('twitter'))
                              <strong class="text-danger">{{ $errors->first('twitter') }}</strong>
                          @endif
                          <div class="input-group">
                              <input type="text" class="form-control" id="twitter" name="twitter" placeholder="{{ __('panel.twitter_url') }}">
                              <span class="input-group-addon">
                        <span class="glyphicon glyphicon-heart"></span>
                      </span>
                          </div>
                      </div>
                  </div>
              </div>

                @foreach(config('translatable.locales') as $locale => $lang)
                    <h1>{{ $locale . ' --'. $lang }}</h1>
                  <div class="row">
                      <div class="col-xs-6">
                          <div class="form-group{{ $errors->has('title') ? ' has-error' : '' }}">
                              <label for="title">{{ __('panel.association_name') }}</label>
                              @if ($errors->has('title'))
                                  <strong class="text-danger">{{ $errors->first('title') }}</strong>
                              @endif
                              <div class="input-group">
                                  <input type="text" value="{{old('title')}}" class="form-control" name="{{$locale}}[title]" id="title" placeholder="{{ __('panel.enter_name') }}" >
                                  <span class="input-group-addon">
                      <span class="glyphicon glyphicon-home"></span>
                    </span>
                              </div>
                          </div>
                      </div>
                      <div class="col-xs-6">
                          <div class="form-group{{ $errors->has('manager') ? ' has-error' : '' }}">
                              <label for="manager">{{ __('panel.name_of_responsible_person') }}</label>
                              @if ($errors->has('manager'))
                                  <strong class="text-danger">{{ $errors->first('manager') }}</strong>
                              @endif
                              <div class="input-group">
                                  <input type="text" class="form-control" id="manager" name="{{$locale}}[manager]" placeholder="{{ __('panel.for_further_clarifications') }}" >
                                  <span class="input-group-addon">
                      <span class="glyphicon glyphicon-user"></span>
                    </span>
                              </div>
                          </div>
                      </div>

                  </div>

                  <div class="col-xs-6 form-group{{ $errors->has('meta_description') ? ' has-error' : '' }}">
                      <label for="meta_description">{{ __('panel.meta_description') }}</label>
                      @if ($errors->has('meta_description'))
                          <strong class="text-danger">{{ $errors->first('meta_description') }}</strong>
                      @endif
                      <div class="input-group">
                          <input type="text" value="{{old('meta_description')}}" class="form-control" name="{{$locale}}[meta_description]" id="meta_description" placeholder="meta_description" >
                          <span class="input-group-addon">
                <span class="glyphicon glyphicon-home"></span>
              </span>
                      </div>
                  </div>

                  <div class="col-xs-6 form-group{{ $errors->has('meta_keywords') ? ' has-error' : '' }}">
                      <label for="meta_keywords">{{ __('panel.meta_keywords') }}</label>
                      @if ($errors->has('meta_keywords'))
                          <strong class="text-danger">{{ $errors->first('meta_keywords') }}</strong>
                      @endif
                      <div class="input-group">
                          <input type="text" value="{{old('meta_keywords')}}" class="form-control" name="{{$locale}}[meta_keywords]" id="meta_keywords" placeholder="meta_keywords" >
                          <span class="input-group-addon">
                <span class="glyphicon glyphicon-home"></span>
              </span>
                      </div>
                  </div>

                  <div class="form-group{{ $errors->has('description') ? ' has-error' : '' }}">
                      <label for="description">{{ __('front.description') }}</label>
                      @if ($errors->has('description'))
                          <strong class="text-danger">{{ $errors->first('description') }}</strong>
                      @endif
                      <div class="input-group">
                          <textarea name="{{$locale}}[description]" id="description" class="form-control" rows="5" ></textarea>
                          <span class="input-group-addon">
                        <span class="glyphicon glyphicon-info-sign"></span>
                      </span>
                      </div>
                  </div>

              @endforeach
              <div class="form-group{{ $errors->has('header') ? ' has-error' : '' }}">
                  <label for="header">{{ __('panel.header') }}</label>
                  @if ($errors->has('header'))
                      <strong class="text-danger">{{ $errors->first('header') }}</strong>
                  @endif
                  <div class="input-group">
                      <input type="file" name="header">
                      <p class="help-block">{{ __('panel.all_image_types_are_allowed') }}</p>
                  </div>
              </div>

              <div class="row">
                  <div class="col-xs-3">
                      <div class="form-group{{ $errors->has('logo') ? ' has-error' : '' }}">
                          <label for="logo">{{ __('front.logo') }}</label>
                          @if ($errors->has('logo'))
                              <strong class="text-danger">{{ $errors->first('logo') }}</strong>
                          @endif
                          <div class="input-group">
                              <input type="file" name="logo">
                              <p class="help-block">{{ __('panel.all_image_types_are_allowed') }}</p>
                          </div>
                      </div>
                  </div>
                  <div class="col-xs-3">
                      <div class="form-group{{ $errors->has('image1') ? ' has-error' : '' }}">
                          <label for="image1">{{ __('panel.homepage_image_2') }}</label>
                          @if ($errors->has('image1'))
                              <strong class="text-danger">{{ $errors->first('image1') }}</strong>
                          @endif
                          <div class="input-group">
                              <input type="file" name="image1">
                              <p class="help-block">{{ __('panel.all_image_types_are_allowed') }}</p>
                          </div>
                      </div>
                  </div>
                  <div class="col-xs-3">
                      <div class="form-group{{ $errors->has('image2') ? ' has-error' : '' }}">
                          <label for="image2">{{ __('panel.association_list_image') }}</label>
                          @if ($errors->has('image2'))
                              <strong class="text-danger">{{ $errors->first('image2') }}</strong>
                          @endif
                          <div class="input-group">
                              <input type="file" name="image2">
                              <p class="help-block">{{ __('panel.all_image_types_are_allowed') }}</p>
                          </div>
                      </div>
                  </div>
                  <div class="col-xs-3">
                      <div class="form-group{{ $errors->has('image3') ? ' has-error' : '' }}">
                          <label for="image3">{{ __('panel.association_page_images') }}</label>
                          @if ($errors->has('image3'))
                              <strong class="text-danger">{{ $errors->first('image3') }}</strong>
                          @endif
                          <div class="input-group">
                              <input type="file" name="image3">
                              <p class="help-block">{{ __('panel.all_image_types_are_allowed') }}</p>
                          </div>
                      </div>
                  </div>
              </div>

    </div>

          <input type="submit" name="submit" id="submit" value="{{ __('front.submit') }}" class="btn btn-info btn-block">
      </form>
  </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
