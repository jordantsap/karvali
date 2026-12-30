<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('bottom.newsletter_unsubscribe') }}</title>
</head>
<body>
    <h1>{{ __('bottom.newsletter_unsubscribe') }}</h1>
    <p>{{ __('bottom.newsletter_unsubscribe_text', ['email' => $newsletter->email]) }}</p>
    <form method="post" action="{{ $confirmUrl }}">
        {{ csrf_field() }}
        <button type="submit">{{ __('bottom.newsletter_unsubscribe') }}</button>
    </form>
</body>
</html>
