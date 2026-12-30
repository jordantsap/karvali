@extends('errors::illustrated-layout')

@section('title', __('front.forbidden'))
@section('code', '403')
@section('message', __($exception->getMessage() ?: 'Forbidden'))
@section('image', asset('images/errorpage.jpg'))
