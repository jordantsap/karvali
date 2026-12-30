@extends('errors::illustrated-layout')

@section('title', __('front.unauthorized'))
@section('code', '401')
@section('message', __('front.unauthorized'))
@section('image', asset('images/errorpage.jpg'))
