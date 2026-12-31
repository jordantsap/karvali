@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
  <section class="content-header"><h1>{{ __('panel.my_profile') }}</h1></section>
  <section class="content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    <div class="box"><div class="box-header with-border"><h3 class="box-title">{{ __('panel.my_activity') }}</h3></div>
      <div class="box-body"><div class="row">
        @foreach($counters as $c)
        <div class="col-md-3"><div class="small-box bg-aqua"><div class="inner"><h3>{{ $c['count'] }}</h3><p>{{ $c['label'] }}</p></div>
        <a href="{{ $c['url'] }}" class="small-box-footer">{{ $c['label'] }}</a></div></div>
        @endforeach
      </div>
      <p><strong>{{ __('panel.membership_status') }}:</strong>
      @if($membership) {{ $membership->plan?->name }} — {{ $membership->start_date }} / {{ $membership->end_date }}
      @else {{ __('panel.no_active_membership') }} @endif</p>
      </div></div>
    <div class="box"><div class="box-body">
      @if($user->avatar)<img src="{{ asset('images/avatars/' . $user->avatar) }}" alt="" style="max-width:120px">@endif
      <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="form-group"><label>{{ __('panel.fullname') }}</label><input name="fullname" class="form-control" value="{{ old('fullname', $user->fullname) }}"></div>
        <div class="form-group"><label>{{ __('panel.username') }}</label><input name="username" class="form-control" value="{{ old('username', $user->username) }}" required></div>
        <div class="form-group"><label>{{ __('panel.tel') }}</label><input name="tel" class="form-control" value="{{ old('tel', $user->tel) }}"></div>
        <div class="form-group"><label>{{ __('panel.mobile') }}</label><input name="mobile" class="form-control" value="{{ old('mobile', $user->mobile) }}"></div>
        <div class="form-group"><label>{{ __('panel.avatar') }}</label><input type="file" name="avatar" accept="image/*"></div>
        <button class="btn btn-primary">{{ __('panel.save') }}</button>
      </form>
    </div></div>
    <div class="box"><div class="box-header with-border"><h3 class="box-title">{{ __('panel.change_email') }}</h3></div><div class="box-body">
      <form method="POST" action="{{ route('admin.profile.email') }}">@csrf @method('PUT')
        <div class="form-group"><label>{{ __('panel.email') }}</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
        <div class="form-group"><label>{{ __('panel.current_password') }}</label><input type="password" name="current_password" class="form-control" required></div>
        <button class="btn btn-primary">{{ __('panel.change_email') }}</button>
      </form>
    </div></div>
    <div class="box"><div class="box-header with-border"><h3 class="box-title">{{ __('panel.change_password') }}</h3></div><div class="box-body">
      <form method="POST" action="{{ route('admin.profile.password') }}">@csrf @method('PUT')
        <div class="form-group"><label>{{ __('panel.current_password') }}</label><input type="password" name="current_password" class="form-control" required></div>
        <div class="form-group"><label>{{ __('panel.new_password') }}</label><input type="password" name="password" class="form-control" required></div>
        <div class="form-group"><label>{{ __('panel.confirm_password') }}</label><input type="password" name="password_confirmation" class="form-control" required></div>
        <button class="btn btn-primary">{{ __('panel.change_password') }}</button>
      </form>
    </div></div>
  </section>
</div>
@endsection
