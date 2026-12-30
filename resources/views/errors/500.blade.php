@extends('errors::illustrated-layout')

@section('title', __('front.server_error'))
@section('code', '500')
@section('message', __('front.server_error'))
@section('image', asset('images/errorpage.jpg'))
