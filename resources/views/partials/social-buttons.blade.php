@if(config('services.social_buttons_preview') || config('services.google.client_id') || config('services.facebook.client_id'))
<div class="social-login text-center" style="margin-top:15px">
    <p>{{ __('front.social_or') }}</p>
    @if(!empty($socialCustomerNote))
        <p class="text-muted">{{ __('front.social_customer_note') }}</p>
    @endif
    @if(config('services.social_buttons_preview') || config('services.google.client_id'))
        <a class="btn btn-default" href="{{ route('social.redirect', 'google') }}">
            <i class="fab fa-google"></i> {{ __('front.social_google') }}
        </a>
    @endif
    @if(config('services.social_buttons_preview') || config('services.facebook.client_id'))
        <a class="btn btn-default" href="{{ route('social.redirect', 'facebook') }}">
            <i class="fab fa-facebook"></i> {{ __('front.social_facebook') }}
        </a>
    @endif
    @error('social')<p class="text-danger">{{ $message }}</p>@enderror
</div>
@endif
