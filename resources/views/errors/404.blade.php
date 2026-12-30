@extends('errors::illustrated-layout')

@section('title', __('front.not_found'))
@section('code', '404')
@section('message', __('front.not_found'))
@section('image', asset('images/errorpage.jpg'))
