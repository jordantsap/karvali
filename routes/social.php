<?php
use Illuminate\Support\Facades\Route;
// Social login/register (Google, Facebook) μέσω laravel/socialite.
Route::get('auth/{provider}/redirect', 'Auth\SocialController@redirect')->name('social.redirect');
Route::get('auth/{provider}/callback', 'Auth\SocialController@callback')->name('social.callback');
