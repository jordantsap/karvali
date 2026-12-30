@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>
      {{ __('panel.new_event') }}
    </h1>
  </section>

  <section class="content">
    <div class="box">
      <form action="{{ route('admin.events.store') }}" method="post" role="form" enctype="multipart/form-data">
        {{ csrf_field() }}
        <div class="box-body">
          <div class="form-group{{ $errors->has('title') ? ' has-error' : '' }}">
            <label for="title">{{ __('panel.event_organizer_name') }}</label>
            @if ($errors->has('title'))
            <strong class="text-danger">{{ $errors->first('title') }}</strong> @endif
            <div class="input-group">
              <input type="text" value="{{ old('title') }}" class="form-control" name="title" id="title"
                placeholder="{{ __('panel.enter_name') }}" required>
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-home"></span>
              </span>
            </div>
          </div>

          <div class="form-group{{ $errors->has('meta_description') ? ' has-error' : '' }}">
            <label for="meta_description">{{ __('panel.meta_description') }}</label>
            @if ($errors->has('meta_description'))
            <strong class="text-danger">{{ $errors->first('meta_description') }}</strong> @endif
            <div class="input-group">
              <input type="text" value="{{ old('meta_description') }}" class="form-control" name="meta_description" id="meta_description"
                placeholder="meta_description" required>
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-home"></span>
              </span>
            </div>
          </div>

          <div class="form-group{{ $errors->has('meta_keywords') ? ' has-error' : '' }}">
            <label for="meta_keywords">{{ __('panel.meta_keywords') }}</label>
            @if ($errors->has('meta_keywords'))
            <strong class="text-danger">{{ $errors->first('meta_keywords') }}</strong> @endif
            <div class="input-group">
              <input type="text" value="{{ old('meta_keywords') }}" class="form-control" name="meta_keywords" id="meta_keywords"
                placeholder="meta_keywords" required>
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-home"></span>
              </span>
            </div>
          </div>

          <div class="row">
            <div class="col-xs-2 form-group">
              <label for="active">{{ __('panel.publish_nbsp') }}
                <input type="checkbox" name="active" value="1">
              </label>
            </div>
            <div class="col-xs-5">
              <div class="form-group{{ $errors->has('entrance') ? ' has-error' : '' }}">
                <label for="entrance">{{ __('panel.entrance_price') }}</label>
                @if ($errors->has('entrance'))
                  <strong class="text-danger">{{ $errors->first('entrance') }}</strong>
                @endif
                <div class="input-group">
                  <input type="text" value="{{ old('entrance') }}" class="form-control" id="entrance"
                    name="entrance" placeholder="{{ __('panel.entrance_price_if_applicable_otherwise_free') }}"
                    required>
                  <span class="input-group-addon">
                    <span class="glyphicon glyphicon-euro"></span>
                  </span>
                </div>
              </div>
            </div>
            <div class="col-xs-5">
              <div class="form-group{{ $errors->has('telephone') ? ' has-error' : '' }}">
                <label for="telephone">{{ __('panel.phone') }}</label>
                @if ($errors->has('telephone'))
                  <strong class="text-danger">{{ $errors->first('telephone') }}</strong>
                 @endif
                <div class="input-group">
                  <input type="text" value="{{ old('telephone') }}" class="form-control" id="telephone"
                    name="telephone" placeholder="{{ __('panel.contact_phone') }}" required>
                  <span class="input-group-addon">
                    <span class="glyphicon glyphicon-earphone"></span>
                  </span>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-xs-3">
              <div class="form-group{{ $errors->has('start_date') ? ' has-error' : '' }}">
                <label for="start_date">{{ __('panel.start_date') }}</label>
                @if ($errors->has('start_date'))
                <strong class="text-danger">{{ $errors->first('start_date') }}</strong>                @endif
                <div class="input-group">
                  <input type="date" value="{{ old('start_date') }}" class="form-control" id="start_date"
                    name="start_date" placeholder="{{ __('panel.event_date') }}" required>
                  <span class="input-group-addon">
                    <span class="glyphicon glyphicon-calendar"></span>
                  </span>
                </div>
              </div>
            </div>
            <div class="col-xs-3">
              <div class="form-group{{ $errors->has('start_time') ? ' has-error' : '' }}">
                <label for="start_time">{{ __('panel.start_time') }}</label>
                @if ($errors->has('start_time'))
                <strong class="text-danger">{{ $errors->first('start_time') }}</strong>                @endif
                <div class="input-group">
                  <input type="time" value="{{ old('start_time') }}" class="form-control" id="start_time"
                    name="start_time" placeholder="" required>
                  <span class="input-group-addon">
                    <span class="glyphicon glyphicon-time"></span>
                  </span>
                </div>
              </div>
            </div>
            <div class="col-xs-3">
              <div class="form-group{{ $errors->has('end_date') ? ' has-error' : '' }}">
                <label for="end_date">{{ __('panel.end_date') }}</label>
                @if ($errors->has('end_date'))
                <strong class="text-danger">{{ $errors->first('end_date') }}</strong>                @endif
                <div class="input-group">
                  <input type="date" value="{{ old('end_date') }}" class="form-control" id="end_date"
                    name="end_date" placeholder="{{ __('panel.end_date') }}" required>
                  <span class="input-group-addon">
                    <span class="glyphicon glyphicon-calendar"></span>
                  </span>
                </div>
              </div>
            </div>
            <div class="col-xs-3">
              <div class="form-group{{ $errors->has('end_time') ? ' has-error' : '' }}">
                <label for="end_time">{{ __('panel.end_time') }}</label>
                @if ($errors->has('end_time'))
                <strong class="text-danger">{{ $errors->first('end_time') }}</strong>                @endif
                <div class="input-group">
                  <input type="time" value="{{ old('end_time') }}" class="form-control" id="end_time"
                    name="end_time" placeholder="" required>
                  <span class="input-group-addon">
                    <span class="glyphicon glyphicon-time"></span>
                  </span>
                </div>
              </div>
            </div>
          </div>

          <div class="form-group{{ $errors->has('header') ? ' has-error' : '' }}">
            <label for="header">{{ __('panel.header') }}</label>
            @if ($errors->has('header'))
            <strong class="text-danger">{{ $errors->first('header') }}</strong>                @endif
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
                <strong class="text-danger">{{ $errors->first('logo') }}</strong>                @endif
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
                <strong class="text-danger">{{ $errors->first('image1') }}</strong>                @endif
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
                <strong class="text-danger">{{ $errors->first('image2') }}</strong>                @endif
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
                <strong class="text-danger">{{ $errors->first('image3') }}</strong>                @endif
                <div class="input-group">
                  <input type="file" name="image3">
                  <p class="help-block">{{ __('panel.all_image_types_are_allowed') }}</p>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-xs-6 form-group{{ $errors->has('website') ? ' has-error' : '' }}">
              <label for="website">{{ __('panel.website') }}</label>
              @if ($errors->has('website'))
              <strong class="text-danger">{{ $errors->first('website') }}</strong>              @endif
              <div class="input-group">
                <input type="text" value="{{ old('website') }}" class="form-control" id="website"
                  name="website" placeholder="{{ __('panel.website') }}">
                <span class="input-group-addon">
                  <span class="glyphicon glyphicon-globe"></span>
                </span>
              </div>
            </div>
            <div class="col-xs-6 form-group{{ $errors->has('email') ? ' has-error' : '' }}">
              <label for="email">{{ __('panel.e_mail') }}</label>
              @if ($errors->has('email'))
              <strong class="text-danger">{{ $errors->first('email') }}</strong>              @endif
              <div class="input-group">
                <input type="email" value="{{ old('email') }}" class="form-control" id="email" name="email"
                  placeholder="{{ __('panel.e_mail') }}" required>
                <span class="input-group-addon">
                  <span class="glyphicon glyphicon-envelope"></span>
                </span>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-xs-6 form-group{{ $errors->has('facebook') ? ' has-error' : '' }}">
              <label for="facebook">Facebook</label>
              @if ($errors->has('facebook'))
              <strong class="text-danger">{{ $errors->first('facebook') }}</strong>              @endif
              <div class="input-group">
                <input type="text" value="{{ old('facebook') }}" class="form-control" id="facebook"
                  name="facebook" placeholder="facebook">
                <span class="input-group-addon">
                  <span class="glyphicon glyphicon-thumbs-up"></span>
                </span>
              </div>
            </div>
            <div class="col-xs-6 form-group{{ $errors->has('twitter') ? ' has-error' : '' }}">
              <label for="twitter">Twitter</label>
              @if ($errors->has('twitter'))
              <strong class="text-danger">{{ $errors->first('twitter') }}</strong>              @endif
              <div class="input-group">
                <input type="text" value="{{ old('twitter') }}" class="form-control" id="twitter"
                  name="twitter" placeholder="Twitter">
                <span class="input-group-addon">
                  <span class="glyphicon glyphicon-heart"></span>
                </span>
              </div>
            </div>
          </div>


          <div class="row">
            <div class="col-xs-12">
              <div class="form-group{{ $errors->has('description') ? ' has-error' : '' }}">
                <label for="description">{{ __('front.description') }}</label>
                @if ($errors->has('description'))
                <strong class="text-danger">{{ $errors->first('description') }}</strong>                @endif
                <div class="input-group">
                  <textarea name="description" placeholder="{{ __('front.description') }}" id="description" class="form-control"
                    rows="5" required>{{ old('description') }}</textarea>
                  <span class="input-group-addon">
                    <span class="glyphicon glyphicon-info-sign"></span>
                  </span>
                </div>
                <input type="submit" name="submit" id="submit" value="{{ __('front.submit') }}" class="col-xs-12 btn btn-info btn-block">
              </div>
            </div>
      </form>
      {{-- </div> --}}
      </div>
    </div>
</div>
<!-- /.box -->

</section>
<!-- /.content -->
</div>
</div>
<!-- /.content-wrapper -->
@endsection
