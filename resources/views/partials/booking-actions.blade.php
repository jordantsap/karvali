@foreach(['confirm'=>__('panel.confirm'),'reject'=>__('panel.reject'),'cancel'=>__('panel.cancel'),'mark-paid'=>__('panel.mark_paid')] as $action=>$label)
<form method="POST" action="{{ route($routePrefix.'.'.$action, $booking) }}" style="display:inline">@csrf
<button class="btn btn-sm btn-outline-primary">{{ $label }}</button></form>
@endforeach
