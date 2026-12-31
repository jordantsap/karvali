<header class="main-header">

  <!-- Logo -->
  <a target="_blank" href="{{url('/')}}" class="logo">
    <!-- mini logo for sidebar mini 50x50 pixels -->
    <span class="logo-mini"><b>{{config('app.name')}}</b>.gr</span>
    <!-- logo for regular state and mobile devices -->
    <span class="logo-lg"><b>{{config('app.name')}}</b> gr</span>
  </a>

  <!-- Header Navbar -->
  <nav class="navbar navbar-static-top" role="navigation">
    <!-- Sidebar toggle button-->
    <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
      <i class="fas fa-bars"></i>
      <span class="sr-only">{{ __('panel.toggle_navigation') }}</span>
    </a>
{{--      <ul class="">--}}
      <div class="navbar-brand">
          {{__('header.langswitch')}}
      </div>
          @foreach (config('translatable.locales') as $lang => $language)
                            @if ($lang != app()->getLocale())
{{--                              <li class="nav-item">--}}
              <a class="btn btn-primary" href="{{ route('lang.switch', $lang) }}">
                  {{ $language }}
              </a>
{{--                              </li>--}}
                            @endif
          @endforeach

{{--      </ul>--}}

    <!-- Navbar Right Menu -->
    <div class="navbar-custom-menu">

      <ul class="nav navbar-nav">

        <!-- Messages: style can be found in dropdown.less-->
         <li class="dropdown messages-menu">
          <!-- Menu toggle button -->
          <a href="#" class="dropdown-toggle" data-toggle="dropdown">
            <i class="fa fa-envelope-o"></i>
            <span class="label label-success">4</span>
          </a>
          <ul class="dropdown-menu">
            <li class="header">{{ __('panel.you_have_4_messages') }}</li>
            <li>
              <!-- inner menu: contains the messages -->
              <ul class="menu">
                <li><!-- start message -->
                  <a href="#">
                    <div class="pull-left">
                      <!-- User Image -->
                      <img src="{{asset('admin/dist/img/user2-160x160.jpg')}}" class="img-circle" alt="{{ __('panel.user_image') }}">
                    </div>
                    <!-- Message title and timestamp -->
                    <h4>
                      {{ __('panel.support_team') }}
                      <small><i class="fa fa-clock-o"></i> {{ __('panel.5_mins') }}</small>
                    </h4>
                    <!-- The message -->
                    <p>{{ __('panel.why_not_buy_a_new_awesome_theme') }}</p>
                  </a>
                </li>
                <!-- end message -->
              </ul>
              <!-- /.menu -->
            </li>
            <li class="footer"><a href="#">{{ __('panel.see_all_messages') }}</a></li>
          </ul>
        </li>
        <!-- /.messages-menu -->

        <!-- Notifications Menu -->
         <li class="dropdown notifications-menu">
          <!-- Menu toggle button -->
          <a href="#" class="dropdown-toggle" data-toggle="dropdown">
            <i class="fa fa-bell-o"></i>
            <span class="label label-warning">10</span>
          </a>
          <ul class="dropdown-menu">
            <li class="header">{{ __('panel.you_have_10_notifications') }}</li>
            <li>
              <!-- Inner Menu: contains the notifications -->
              <ul class="menu">
                <li><!-- start notification -->
                  <a href="#">
                    <i class="fa fa-users text-aqua"></i> {{ __('panel.5_new_members_joined_today') }}
                  </a>
                </li>
                <!-- end notification -->
              </ul>
            </li>
            <li class="footer"><a href="#">{{ __('panel.view_all') }}</a></li>
          </ul>
        </li>
        <!-- Notifications Menu -->

        <!-- Tasks Menu -->
         <li class="dropdown tasks-menu">
          <!-- Menu Toggle Button -->
          <a href="#" class="dropdown-toggle" data-toggle="dropdown">
            <i class="fa fa-flag-o"></i>
            <span class="label label-danger">9</span>
          </a>
          <ul class="dropdown-menu">
            <li class="header">{{ __('panel.you_have_9_tasks') }}</li>
            <li>
              <!-- Inner menu: contains the tasks -->
              <ul class="menu">
                <li><!-- Task item -->
                  <a href="#">
                    <!-- Task title and progress text -->
                    <h3>
                      {{ __('panel.design_some_buttons') }}
                      <small class="pull-right">20%</small>
                    </h3>
                    <!-- The progress bar -->
                    <div class="progress xs">
                      <!-- Change the css width attribute to simulate progress -->
                      <div class="progress-bar progress-bar-aqua" style="width: 20%" role="progressbar" aria-valuenow="20" aria-valuemin="0" aria-valuemax="100">
                        <span class="sr-only">{{ __('panel.20_complete') }}</span>
                      </div>
                    </div>
                  </a>
                </li>
                <!-- end task item -->
              </ul>
            </li>
            <li class="footer">
              <a href="#">{{ __('panel.view_all_tasks') }}</a>
            </li>
          </ul>
        </li>
        <!-- User Account Menu -->
        <li class="dropdown user user-menu">
          <!-- Menu Toggle Button -->
          <a href="#" class="dropdown-toggle" data-toggle="dropdown">
            <!-- The user image in the navbar-->
            {{-- <img src="{{asset('images/unsplash2.jpg')}}" class="user-image" alt=""> --}}
            <!-- hidden-xs hides the username on small devices so only the image appears. -->
            <span class="hidden-xs">{{Auth::user()->username}}</span>
          </a>
          <ul class="dropdown-menu">
            <!-- The user image in the menu -->
             <li class="user-header">
              <img src="{{asset('images/unsplash2.jpg')}}" class="user-image" alt="">
              <p>{{Auth::user()->username}} <br>
                <small>{{ __('panel.member_since') }} <br>
                  {{Auth::user()->created_at}}
                </small>
              </p>
            </li>
            <!-- Menu Body -->
             <li class="user-body">
              <div class="row">
                <div class="col-xs-4 text-center">
                  <a href="#">{{ __('panel.followers') }}</a>
                </div>
                <div class="col-xs-4 text-center">
                  <a href="#">{{ __('panel.sales') }}</a>
                </div>
                <div class="col-xs-4 text-center">
                  <a href="#">{{ __('panel.friends') }}</a>
                </div>
              </div>
              <!-- /.row -->
            </li>
            <!-- Menu Footer-->
            <li class="user-footer">
              <div class="pull-left">
                <a href="{{ route('admin.profile') }}" class="btn btn-default btn-flat">{{ __('panel.my_profile') }}</a>
              </div>
              <div class="pull-right">
                <a href="{{ route('logout') }}" class="btn btn-default btn-flat" onclick="event.preventDefault();
                document.getElementById('logout-form').submit();">{{ __('front.logout') }}</a>
              <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                {{ csrf_field() }}
              </form>
              </div>
            </li>
          </ul>
        </li>
        <!-- Control Sidebar Toggle Button -->
        {{-- <li>
          <a href="#" data-toggle="control-sidebar"><i class="fa fa-gears"></i></a>
        </li> --}}
      </ul>
    </div>
  </nav>
</header>
