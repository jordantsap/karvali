@extends('errors::illustrated-layout')

@section('title', __('front.too_many_requests'))
@section('code', '429')
@section('message', __('front.too_many_requests'))
@section('image', asset('images/errorpage.jpg'))
