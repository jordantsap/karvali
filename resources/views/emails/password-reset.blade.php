@component('mail::message')
<div style="border-top:6px solid #6f42c1;padding-top:18px;">
<h1 style="color:#4b2e83;margin:0 0 14px;">{{ __('passwords.subject', [], $locale) }}</h1>

@if(!empty($name))
<p>{{ __('passwords.greeting', ['name' => $name], $locale) }}</p>
@endif

<p>{{ __('passwords.line', [], $locale) }}</p>

@component('mail::button', ['url' => $url, 'color' => 'primary'])
{{ __('passwords.action', [], $locale) }}
@endcomponent

<p>{{ __('passwords.expiry', ['minutes' => $expire], $locale) }}</p>
<p>{{ __('passwords.ignore', [], $locale) }}</p>
<p>{{ __('passwords.salutation', [], $locale) }}<br>{{ config('app.name') }}</p>
</div>
@endcomponent
