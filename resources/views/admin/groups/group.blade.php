@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      Group : {{ \App\Services\TranslationFallback::value($group, 'title') }}
      @can ('update-groups', App\Models\Group::class)

      @endcan
    </h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
      <div class="box-body">
      <div class="row">
        <div class="col-xs-9">
          <div class="form-group">
            <label for="title">{{ __('panel.association_name') }}</label>
            <div class="input-group">
              <input type="text" value="{{ \App\Services\TranslationFallback::value($group, 'title') }}" class="form-control" name="title"
                id="title" placeholder="{{ __('panel.enter_name') }}" required>
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-home"></span>
              </span>
            </div>
          </div>
        </div>
        <div class="col-xs-3">
          <div class="form-group">
            <label for="category">{{ __('front.category') }}</label>
            <div class="form-control" name="category" id="category">
              {{-- @if( ! empty($group->category)){{ $group->category->name }}
                  @else Null
              @endif --}}
            </div>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label for="meta_description">{{ __('panel.meta_description') }}</label>
        <div class="input-group">
          <input type="text" value="{{ \App\Services\TranslationFallback::value($group, 'meta_description') }}" class="form-control" name="meta_description"
            id="meta_description" placeholder="meta_description" required>
          <span class="input-group-addon">
            <span class="glyphicon glyphicon-home"></span>
          </span>
        </div>
      </div>

      <div class="form-group">
        <label for="meta_keywords">{{ __('panel.meta_keywords') }}</label>
        <div class="input-group">
          <input type="text" value="{{ \App\Services\TranslationFallback::value($group, 'meta_keywords') }}" class="form-control" name="meta_keywords"
            id="meta_keywords" placeholder="meta_keywords" required>
          <span class="input-group-addon">
            <span class="glyphicon glyphicon-home"></span>
          </span>
        </div>
      </div>

      <div class="row">
        <div class="col-xs-2 form-group">
          <label for="active"> {{ __('panel.active') }}
            <input type="checkbox" name="active" value="1" @if ($group->active == 1)
              {{'checked'}}
            @endif>
          </label>
        </div>
        <div class="col-xs-7">
          <div class="form-group">
            <label for="manager">{{ __('panel.name_of_responsible_person') }}</label>
            <div class="input-group">
              <input type="text" value="{{ \App\Services\TranslationFallback::value($group, 'manager') }}" class="form-control" id="manager"
                name="manager" placeholder="{{ __('panel.for_further_clarifications') }}" required>
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-user"></span>
              </span>
            </div>
          </div>
        </div>

        <div class="col-xs-3">
          <div class="form-group">
            <label for="telephone">{{ __('panel.phone') }}</label>
            <div class="input-group">
              <input type="text" value="{{ $group->telephone }}" class="form-control" id="telephone"
                name="telephone" placeholder="{{ __('panel.mobile_or_landline') }}" required>
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-earphone"></span>
              </span>
            </div>
          </div>
        </div>

      </div>
      <!--2cond row-->

      <div class="form-group">
        <label for="header">{{ __('panel.header') }}</label>
        <div class="input-group">
          <img width="100%" height="200px" src="{{ asset('images/venues/'.$group->header) }}" alt="">
        </div>
      </div>

      <div class="row">
        <div class="col-xs-3">
          <div class="form-group">
            <label for="logo">{{ __('front.logo') }}</label>
            <div class="input-group">
              <img width="100%" height="200px" src="{{ asset('images/venues/'.$group->logo) }}" alt="">
            </div>
          </div>
        </div>
        <div class="col-xs-3">
          <div class="form-group">
            <label for="image1">{{ __('panel.homepage_image_2') }}</label>
            <div class="input-group">
              <img width="100%" height="200px" src="{{ asset('images/venues/'.$group->image1) }}" alt="">
            </div>
          </div>
        </div>
        <div class="col-xs-3">
          <div class="form-group">
            <label for="image2">{{ __('panel.association_list_image') }}</label>
            <div class="input-group">
              <img width="100%" height="200px" src="{{ asset('images/venues/'.$group->image2) }}" alt="">
            </div>
          </div>
        </div>
        <div class="col-xs-3">
          <div class="form-group">
            <label for="image3">{{ __('panel.association_page_images') }}</label>
            <div class="input-group">
              <img width="100%" height="200px" src="{{ asset('images/venues/'.$group->image3) }}" alt="">
            </div>
          </div>
        </div>
      </div>
      <!--6-->

      <div class="row">
        <div class="col-xs-6">
          <div class="form-group">
            <label for="email">{{ __('panel.e_mail') }}</label>
            <div class="input-group">
              <input type="text" value="{{ $group->email }}" class="form-control" id="email" name="email"
                placeholder="{{ __('panel.e_mail') }}" required>
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-envelope"></span>
              </span>
            </div>
          </div>
        </div>
        <div class="col-xs-6">
          <div class="form-group">
            <label for="website">{{ __('panel.website') }}</label>
            <div class="input-group">
              <input type="text" value="{{ $group->website }}" class="form-control" id="website"
                name="website" placeholder="{{ __('panel.website') }}">
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-globe"></span>
              </span>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-xs-6">
          <div class="form-group">
            <label for="facebook">Facebook</label>
            <div class="input-group">
              <input type="text" value="{{ $group->facebook }}" class="form-control" name="facebook"
                id="facebook" placeholder="{{ __('panel.facebook_url') }}">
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
              <input type="text" value="{{ $group->twitter }}" class="form-control" id="twitter"
                name="twitter" placeholder="{{ __('panel.twitter_url') }}">
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-heart"></span>
              </span>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-xs-12">
          <div class="form-group">
            <label for="description">{{ __('front.description') }}</label>
            <div class="input-group">
              <textarea name="description" id="description" class="form-control" rows="5" required>{{ \App\Services\TranslationFallback::value($group, 'description') }}</textarea>
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-info-sign"></span>
              </span>
            </div>
          </div>
        </div>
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
