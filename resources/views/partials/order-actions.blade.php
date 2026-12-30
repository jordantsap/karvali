@foreach(['confirm'=>__('panel.confirm'),'ship'=>__('panel.ship'),'ready'=>__('panel.ready_for_pickup'),'complete'=>__('panel.complete'),'reject'=>__('panel.reject'),'cancel'=>__('panel.cancel'),'mark-paid'=>__('panel.mark_paid')] as $action=>$label)
<form method="POST" action="{{ route($routePrefix.'.'.$action, $order) }}" style="display:inline">@csrf
<button class="btn btn-sm btn-outline-primary">{{ $label }}</button></form>
@endforeach
