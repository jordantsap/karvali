<!-- resources/views/emails/user_registered.blade.php -->

<!DOCTYPE html>
<html>
<head>
    <title>{{ __('front.new_user_registered') }}</title>
</head>
<body>
<h1>{{ __('front.hello_admin') }}</h1>
<p>{{ __('front.new_user_text') }}</p>
<p>{{ __('front.name') }}: {{ $user->fullname }}</p>
<p>{{ __('front.name') }}: {{ $user->username }}</p>
<p>{{ __('front.email') }}: {{ $user->email }}</p>
<p>{{ __('front.role') }}: {{ $user->displayRoleNames() }}</p>


<p>{{ __('front.thank_you') }}</p>
</body>
</html>
