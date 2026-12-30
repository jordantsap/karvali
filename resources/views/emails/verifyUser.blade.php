<!DOCTYPE html>
<html>
<head>
<title>{{ __('front.welcome_email') }}</title>
</head>
<body>
<h2>{{ __('front.welcome_site') }} {{$user['name']}}</h2>
<br/>
{{ __('front.verify_text') }} {{$user['email']}}
<br/>
<a href="{{url('verify', $user->verifyUser->token)}}">{{ __('front.verify_email') }}</a>
</body>
</html>
