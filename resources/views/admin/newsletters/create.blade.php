@extends('admin.layouts.app')

@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <h1>
                {{ __('panel.new_newsletter') }}
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">

            <!-- Default box -->
            <div class="box">
                <form method="post" action="{{ route('admin.newsletters.store') }}">
                    @csrf
                    <div class="box-body">

                        <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                            <label for="email">{{ __('front.name') }}</label>
                            @if ($errors->has('name'))
                                <strong class="text-danger">{{ $errors->first('name') }}</strong>
                            @endif
                            <div class="input-group">
                                <input type="text" value="{{ old('name') }}" class="form-control" id="name" name="name"
                                       placeholder="{{ __('front.name') }}" required>
                                <span class="input-group-addon">
                                    <span class="glyphicon glyphicon-envelope"></span>
                                  </span>
                            </div>
                        </div>
                        <div class="form-group{{ $errors->has('email') ? ' has-error' : '' }}">
                            <label for="email">{{ __('panel.e_mail') }}</label>
                            @if ($errors->has('email'))
                                <strong class="text-danger">{{ $errors->first('email') }}</strong>
                            @endif
                            <div class="input-group">
                                <input type="text" value="{{ old('email') }}" class="form-control" id="email"
                                       name="email" placeholder="{{ __('panel.e_mail') }}" required>
                                <span class="input-group-addon">
                                    <span class="glyphicon glyphicon-envelope"></span>
                                  </span>
                            </div>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">{{ __('front.submit') }}</button>
                        </div>
                        <!-- /.box-body -->

                </form>
            </div>
            <!-- /.box -->

        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->
@endsection
