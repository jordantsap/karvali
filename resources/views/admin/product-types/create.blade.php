@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
    <section class="content-header"><h1>{{ __('panel.create_new_product_type') }}</h1></section>
    <section class="content"><div class="box">
        <form method="post" action="{{ route('admin.product-types.store') }}">
            @csrf
            <div class="box-body">
                @foreach(['el', 'en'] as $locale)
                    <div class="form-group{{ $errors->has($locale . '.title') ? ' has-error' : '' }}">
                        <label for="title_{{ $locale }}">{{ __('efood.title') }} {{ strtoupper($locale) }}</label>
                        <input id="title_{{ $locale }}" type="text" class="form-control"
                               name="{{ $locale }}[title]" maxlength="255"
                               value="{{ old($locale . '.title') }}" @if($locale === 'el') required @endif>
                        @error($locale . '.title')<span class="help-block"><strong>{{ $message }}</strong></span>@enderror
                    </div>
                @endforeach
            </div>
            <div class="box-footer">
                <button type="submit" class="btn btn-primary">{{ __('efood.save') }}</button>
                <a class="btn btn-default" href="{{ route('admin.product-types.index') }}">{{ __('panel.back') }}</a>
            </div>
        </form>
    </div></section>
</div>
@endsection
