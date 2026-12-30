@hasanyrole('Company/Products Owner|Accommodation/Rooms Owner|Venue/Events Owner|Group/Events Owner')
@if (!auth()->user()->currentMembership || auth()->user()->currentMembership->end_date <= now())
<li><a><i class="fas fa-exclamation-circle"></i> <span>{{ __('panel.your_subscription_is_not_active') }}</span></a></li>
@endif
@endhasanyrole

@role('Company/Products Owner')
<li>
    <a href="{{ route('owner.companies.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.company_list') }}</span></a>
</li>
<li>
    <a href="{{ route('owner.companies.create') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.create_company') }}</span></a>
</li>

{{--<li>--}}
{{--    <a href="{{ route('owner.product-attributes.index') }}"><i class="fas fa-shopping-bag"></i> <span>Product-attributes List</span></a>--}}
{{--</li>--}}
{{--<li>--}}
{{--    <a href="{{ route('owner.product-attributes.create') }}"><i class="fas fa-shopping-bag"></i> <span>Create Product Attributes</span></a>--}}
{{--</li>--}}

<li>
    <a href="{{ route('owner.products.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.products_list') }}</span></a>
</li>
<li>
    <a href="{{ route('owner.products.create') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.create_product') }}</span></a>
</li>
<li><a href="{{ route('owner.orders.index') }}"><i class="fas fa-shopping-cart"></i> <span>{{ __('panel.orders') }}</span></a></li>

<li>
    <a href="{{ route('owner.attributes.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.attributes_list') }}</span></a>
</li>
@hasanyrole('Super-Admin|Admin')
<li>
    <a href="{{ route('owner.attributes.create') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.create_attribute') }}</span></a>
</li>
@endhasanyrole

@endrole
@role('Accommodation/Rooms Owner')

<li><a href="{{ route('owner.accommodations.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.accommodation_list') }}</span></a></li>
<li><a href="{{ route('owner.accommodations.create') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.create_accommodation') }}</span></a>
</li>

<li><a href="{{ route('owner.rooms.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.rooms_list') }}</span></a></li>
<li><a href="{{ route('owner.rooms.create') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.create_room') }}</span></a>
</li>

<li><a href="{{ route('owner.bookings.index') }}"><i class="fas fa-calendar-check"></i> <span>{{ __('panel.bookings') }}</span></a></li>
<li><a href="{{ route('owner.room-types.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.room_types_list') }}</span></a></li>
@hasanyrole('Super-Admin|Admin')
<li><a href="{{ route('owner.room-types.create') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.create_room_type') }}</span></a>
</li>
@endhasanyrole

<li><a href="{{ route('owner.amenities.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.amenities_list') }}</span></a></li>
@hasanyrole('Super-Admin|Admin')
<li><a href="{{ route('owner.amenities.create') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.create_amenity') }}</span></a>
</li>
@endhasanyrole

@endrole

@role('Venue/Events Owner')

<li><a href="{{ route('owner.venues.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.venue_list') }}</span></a></li>
<li><a href="{{ route('owner.venues.create') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.create_venue') }}</span></a>

<li><a href="{{ route('owner.events.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.event_list') }}</span></a></li>
<li><a href="{{ route('owner.events.create') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.create_event') }}</span></a>

@endrole

@role('Group/Events Owner')

<li><a href="{{ route('owner.groups.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.club_list') }}</span></a></li>
<li><a href="{{ route('owner.groups.create') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.create_club') }}</span></a>

<li><a href="{{ route('owner.clubevents.index') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.event_list') }}</span></a></li>
<li><a href="{{ route('owner.clubevents.create') }}"><i class="fas fa-shopping-bag"></i> <span>{{ __('panel.create_event') }}</span></a>

@endrole

