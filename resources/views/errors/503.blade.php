@extends('errors::illustrated-layout')

@section('title', __('front.service_unavailable'))
@section('code', '503')
@section('message', __($exception->getMessage() ?: 'Service Unavailable'))
@section('image', asset('images/closed.jpg'))
