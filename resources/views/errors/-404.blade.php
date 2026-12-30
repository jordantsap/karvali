@extends('layouts.main')

@section('content')
<div class="container">
    <div class="row justify-content-center">
      {{-- @include('auth.sidebar') --}}
        <div class="center-block">
          {{ __('front.error_404_text') }} <a id="btn" href="/">{{ __('front.home') }}</a> {{ __('front.or') }} <a href="javascript:history.back()">{{ __('front.go_back') }}</a>
        </div>
    </div>
</div>
@endsection
