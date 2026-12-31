@extends('layouts.main')
@section('content')
<div class="container" style="padding:30px 15px">
<h1>{{ __('front.customer_dashboard') }}</h1><p>{{ $user->fullname }} ({{ $user->email }})</p>
<div class="row">
{{-- Ίδιος κανόνας με backend κουτιά: αριθμός + κατηγορία μαζί (και 0). --}}
@foreach([['front.profile','admin.profile',null],['front.my_bookings','front.my-bookings',$bookingsCount ?? 0],['front.my_orders','front.my-orders',$ordersCount ?? 0],['front.my_membership','admin.my-membership',null]] as $item)
<div class="col-sm-3"><a class="btn btn-primary btn-block" style="margin:8px 0;padding:18px" href="{{ route($item[1]) }}">{{ $item[2] === null ? __($item[0]) : $item[2].' '.__($item[0]) }}</a></div>
@endforeach
<div class="col-sm-3"><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-default btn-block" style="margin:8px 0;padding:18px">{{ __('front.logout') }}</button></form></div>
</div></div>
@endsection
