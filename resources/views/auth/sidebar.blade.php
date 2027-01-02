@hasanyrole('Company/Products Owner|Accommodation/Rooms Owner|Venue/Events Owner|Group/Events Owner')
@if (!auth()->user()->currentMembership || auth()->user()->currentMembership->end_date <= now())
<li><a><i class="fas fa-exclamation-circle"></i> <span title="{{ __('panel.menu_subscription_inactive_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help">{{ __('panel.menu_subscription_inactive') }}</span></a></li>
@endif
@endhasanyrole

@role('Company/Products Owner')
<li>
    <a href="{{ route('owner.companies.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.companies') }}</span></a>
</li>
<li>
    <a href="{{ route('owner.companies.create') }}"><i class="fas fa-plus-circle"></i> <span>{{ __('panel.create_company') }}</span></a>
</li>

{{--<li>--}}
{{--    <a href="{{ route('owner.product-attributes.index') }}"><i class="fas fa-shopping-bag"></i> <span>Product-attributes List</span></a>--}}
{{--</li>--}}
{{--<li>--}}
{{--    <a href="{{ route('owner.product-attributes.create') }}"><i class="fas fa-shopping-bag"></i> <span>Create Product Attributes</span></a>--}}
{{--</li>--}}

<li>
    <a href="{{ route('owner.products.index') }}"><i class="fas fa-box"></i> <span>{{ __('front.products') }}</span></a>
</li>
<li>
    <a href="{{ route('owner.products.create') }}"><i class="fas fa-plus-circle"></i> <span>{{ __('panel.create_product') }}</span></a>
</li>
<li><a href="{{ route('owner.orders.index') }}" title="{{ __('panel.menu_shop_orders_help') }}" aria-label="{{ __('panel.menu_shop_orders') }}: {{ __('panel.menu_shop_orders_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help"><i class="fas fa-shopping-cart"></i> <span>{{ __('panel.menu_shop_orders') }}</span></a></li>

<li>
    <a href="{{ route('owner.attributes.index') }}"><i class="fas fa-tags"></i> <span>{{ __('panel.attributes') }}</span></a>
</li>
<li>
    <a href="{{ route('owner.attributes.create') }}"><i class="fas fa-plus-circle"></i> <span>{{ __('panel.create_attribute') }}</span></a>
</li>

@endrole
@role('Accommodation/Rooms Owner')

<li><a href="{{ route('owner.accommodations.index') }}"><i class="fas fa-bed"></i> <span>{{ __('panel.accommodations') }}</span></a></li>
<li><a href="{{ route('owner.accommodations.create') }}"><i class="fas fa-plus-circle"></i> <span>{{ __('panel.create_accommodation') }}</span></a>
</li>

<li><a href="{{ route('owner.rooms.index') }}"><i class="fas fa-door-open"></i> <span>{{ __('panel.rooms') }}</span></a></li>
<li><a href="{{ route('owner.rooms.create') }}"><i class="fas fa-plus-circle"></i> <span>{{ __('panel.create_room') }}</span></a>
</li>

<li><a href="{{ route('owner.bookings.index') }}" title="{{ __('panel.menu_room_bookings_help') }}" aria-label="{{ __('panel.menu_room_bookings') }}: {{ __('panel.menu_room_bookings_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help"><i class="fas fa-calendar-check"></i> <span>{{ __('panel.menu_room_bookings') }}</span></a></li>
<li><a href="{{ route('owner.room-types.index') }}" title="{{ __('panel.menu_room_types_help') }}" aria-label="{{ __('panel.menu_room_types') }}: {{ __('panel.menu_room_types_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help"><i class="fas fa-list"></i> <span>{{ __('panel.menu_room_types') }}</span></a></li>
@hasanyrole('Super-Admin|Admin')
<li><a href="{{ route('owner.room-types.create') }}" title="{{ __('panel.menu_create_room_type_help') }}" aria-label="{{ __('panel.menu_create_room_type') }}: {{ __('panel.menu_create_room_type_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help"><i class="fas fa-plus-circle"></i> <span>{{ __('panel.menu_create_room_type') }}</span></a>
</li>
@endhasanyrole

<li><a href="{{ route('owner.amenities.index') }}" title="{{ __('panel.menu_system_amenities_help') }}" aria-label="{{ __('panel.menu_system_amenities') }}: {{ __('panel.menu_system_amenities_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help"><i class="fas fa-concierge-bell"></i> <span>{{ __('panel.menu_system_amenities') }}</span></a></li>
@hasanyrole('Super-Admin|Admin')
<li><a href="{{ route('owner.amenities.create') }}"><i class="fas fa-plus-circle"></i> <span>{{ __('panel.create_amenity') }}</span></a>
</li>
@endhasanyrole

@endrole

@role('Venue/Events Owner')

<li><a href="{{ route('owner.venues.index') }}"><i class="fas fa-map-marker-alt"></i> <span>{{ __('panel.venues') }}</span></a></li>
<li><a href="{{ route('owner.venues.create') }}"><i class="fas fa-plus-circle"></i> <span>{{ __('panel.create_venue') }}</span></a></li>
<li><a href="{{ route('owner.events.index') }}"><i class="fas fa-calendar-alt"></i> <span>{{ __('front.events') }}</span></a></li>
<li><a href="{{ route('owner.events.create') }}"><i class="fas fa-plus-circle"></i> <span>{{ __('panel.create_event') }}</span></a></li>
@endrole

@role('Group/Events Owner')

<li><a href="{{ route('owner.groups.index') }}"><i class="fas fa-users"></i> <span>{{ __('front.groups') }}</span></a></li>
<li><a href="{{ route('owner.groups.create') }}"><i class="fas fa-plus-circle"></i> <span>{{ __('panel.menu_create_club') }}</span></a></li>
<li><a href="{{ route('owner.clubevents.index') }}"><i class="fas fa-calendar-alt"></i> <span>{{ __('front.events') }}</span></a></li>
<li><a href="{{ route('owner.clubevents.create') }}"><i class="fas fa-plus-circle"></i> <span>{{ __('panel.create_event') }}</span></a></li>
@endrole

