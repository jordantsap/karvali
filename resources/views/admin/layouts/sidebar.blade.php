
<aside class="main-sidebar">
  <!-- sidebar: style can be found in sidebar.less -->
  <section class="sidebar">
    <!-- sidebar menu: : style can be found in sidebar.less -->

    <ul class="sidebar-menu">
        <li class="header" style="color:#fff;font-weight:bold;font-size:15px;">{{ Auth::user()->username }} — {{ Auth::user()->displayRoleNames() }}</li>
        <li><a href="{{ route('admin.dashboard') }}">
          <i class="fas fa-tachometer-alt"></i> <span>{{ __('panel.dashboard') }}</span></a>
        </li>
        <li><a href="{{ route('admin.profile') }}">
          <i class="fas fa-user-circle"></i> <span>{{ __('panel.menu_my_profile') }}</span></a>
        </li>

{{--        <li class="dropdown">--}}
{{--            <a href="#" class="dropdown-toggle" data-toggle="dropdown">--}}
{{--                {{__('sidebar.langswitch')}}--}}
{{--                <i class="fas fa-lg fa-globe"></i>--}}
{{--                {{ app()->getLocale() }}--}}
{{--            </a>--}}
{{--            <ul class="dropdown-menu" style="background-color: #0E2231">--}}
{{--                @foreach (config('translatable.locales') as $lang => $language)--}}
{{--                    @if ($lang != app()->getLocale())--}}
{{--                        <li>--}}
{{--                            <a href="{{ route('lang.switch', $lang) }}">--}}
{{--                                {{ $language }}--}}
{{--                            </a>--}}
{{--                        </li>--}}
{{--                    @endif--}}
{{--                @endforeach--}}
{{--            </ul>--}}
{{--        </li>--}}

        @hasanyrole('Super-Admin|Admin')




        @hasrole('Super-Admin')
          <li><a href="{{ route('admin.roles.index') }}">
            <i class="fas fa-users-cog"></i> <span>{{ __('panel.roles') }}</span></a>
          </li>

          <li><a href="{{ route('admin.permissions.index') }}">
            <i class="fas fa-user-plus"></i> <span>{{ __('panel.permissions') }}</span></a></li>

                  <li><a href="{{ route('admin.plan-settings') }}"><i class="fas fa-tags"></i> <span>{{ __('panel.pricing_settings') }}</span></a></li>
        @endhasrole

          <li><a href="{{ route('admin.memberships.index') }}"><i class="fas fa-id-card"></i> <span>{{ __('panel.memberships') }}</span></a></li>
          <li><a href="{{ route('admin.bookings.index') }}" title="{{ __('panel.menu_all_bookings_help') }}" aria-label="{{ __('panel.menu_all_bookings') }}: {{ __('panel.menu_all_bookings_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help">
            <i class="fas fa-calendar-check"></i> <span>{{ __('panel.menu_all_bookings') }}</span></a></li>

          <li><a href="{{ route('admin.orders.index') }}" title="{{ __('panel.menu_all_orders_help') }}" aria-label="{{ __('panel.menu_all_orders') }}: {{ __('panel.menu_all_orders_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help">
            <i class="fas fa-shopping-cart"></i> <span>{{ __('panel.menu_all_orders') }}</span></a></li>

          <li><a href="{{ route('admin.users.index') }}">
            <i class="fas fa-user"></i> <span>{{ __('panel.users') }}</span></a></li>

        <li><a href="{{ route('admin.newsletters.index') }}"><i class="fas fa-envelope"></i> <span>{{ __('panel.newsletters') }}</span></a></li>

        <li><a href="{{ route('admin.adverts.index') }}"><i class="fas fa-bullhorn"></i> <span>{{ __('panel.adverts') }}</span></a></li>

        <li><a href="{{ route('admin.accommodations.index') }}"><i class="fas fa-bed"></i> <span>{{ __('panel.accommodations') }}</span></a></li>

        <li><a href="{{ route('admin.accommodation-types.index') }}"><i class="fas fa-list"></i> <span>{{ __('panel.accommodation_types') }}</span></a></li>

        <li><a href="{{ route('admin.posts.index') }}">
          <i class="fas fa-newspaper"></i> <span>{{ __('panel.posts') }}</span></a></li>
        <li><a href="{{ route('admin.posts.create') }}">
          <i class="fas fa-pen"></i> <span>{{ __('panel.create_post') }}</span></a></li>

        <li><a href="{{ route('admin.companies.index') }}">
          <i class="fas fa-shopping-bag"></i> <span>{{ __('panel.companies') }}</span></a></li>

        <li><a href="{{ route('admin.company-types.index') }}">
                <i class="fas fa-list" aria-hidden="true"></i> <span>{{ __('panel.company_types') }}</span></a></li>


          <li><a href="{{ route('admin.products.index') }}">
            <i class="fas fa-box" aria-hidden="true"></i> <span>{{ __('front.products') }}</span></a></li>

        <li><a href="{{ route('admin.product-types.index') }}">
                <i class="fas fa-list" aria-hidden="true"></i> <span>{{ __('panel.product_types') }}</span></a></li>

        <li><a href="{{ route('admin.attributes.index') }}">
                <i class="fas fa-tags" aria-hidden="true"></i> <span>{{ __('panel.attributes') }}</span></a></li>

        <li><a href="{{ route('admin.attributes.create') }}">
                <i class="fas fa-plus-circle" aria-hidden="true"></i> <span>{{ __('panel.create_attribute') }}</span></a></li>

            <li><a href="{{ route('admin.teams.index') }}">
                    <i class="fas fa-users" aria-hidden="true"></i> <span>{{ __('panel.groups_teams') }}</span></a></li>

          <li><a href="{{ route('admin.events.index') }}">
            <i class="fas fa-calendar" aria-hidden="true"></i> <span>{{ __('front.events') }}</span></a></li>
        @endhasanyrole


        @hasrole('Blogger')
          <li><a href="{{ route('admin.posts.index') }}">
            <i class="fas fa-newspaper"></i> <span>{{ __('panel.posts') }}</span></a></li>
          <li><a href="{{ route('admin.posts.create') }}">
            <i class="fas fa-pen"></i> <span>{{ __('panel.create_post') }}</span></a></li>
        @endhasrole

        {-- Personal buying/booking: Customer + owners, same account/email. --}
        @hasanyrole('Customer|Company/Products Owner|Accommodation/Rooms Owner|Venue/Events Owner|Group/Events Owner')
          <li><a href="{{ route('admin.my-bookings') }}" title="{{ __('panel.menu_my_bookings_help') }}" aria-label="{{ __('panel.menu_my_bookings') }}: {{ __('panel.menu_my_bookings_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help">
            <i class="fas fa-calendar-check"></i> <span>{{ __('panel.menu_my_bookings') }}</span></a></li>
          <li><a href="{{ route('admin.my-orders') }}" title="{{ __('panel.menu_my_orders_help') }}" aria-label="{{ __('panel.menu_my_orders') }}: {{ __('panel.menu_my_orders_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help">
            <i class="fas fa-shopping-cart"></i> <span>{{ __('panel.menu_my_orders') }}</span></a></li>
          <li><a href="{{ route('admin.my-membership') }}" title="{{ __('panel.menu_my_membership_help') }}" aria-label="{{ __('panel.menu_my_membership') }}: {{ __('panel.menu_my_membership_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help">
            <i class="fas fa-id-card"></i> <span>{{ __('panel.menu_my_membership') }}</span></a></li>
        @endhasanyrole

        @hasrole('Company/Products Owner')
          <li><a href="{{ route('owner.pro-orders.index') }}" title="{{ __('panel.menu_live_orders_help') }}" aria-label="{{ __('panel.menu_live_orders') }}: {{ __('panel.menu_live_orders_help') }}" data-toggle="tooltip" data-placement="right" class="karvali-menu-help"><i class="fas fa-bell"></i> <span>{{ __('panel.menu_live_orders') }}</span></a></li>
        @endhasrole
        @include('auth.sidebar')

        <li>
          <a href="{{ route('logout') }}" onclick="event.preventDefault();
                                       document.getElementById('logout-form').submit();">
            <i class="fas fa-sign-out-alt" aria-hidden="true"></i> <span>{{ __('form.logout') }}</span>
          </a>

          <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
            {{ csrf_field() }}
          </form>
      </li>

    </ul>
  </section>
  <!-- /.sidebar -->
</aside>
