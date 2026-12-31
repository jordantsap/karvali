@extends('admin.layouts.app')

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>{{ __('panel.dashboard') }} <small>{{ __('panel.it_all_starts_here') }}</small></h1>
  </section>

  <section class="content">
    <div class="box">
      <div class="box-header with-border">
        <h3 class="box-title">{{ auth()->user()->username }} — {{ auth()->user()->displayRoleNames() }}</h3>
      </div>
      <div class="box-body">
        {{-- My Activity κουτιά μόνο εδώ στο Dashboard, ίδια με μενού ανά ρόλο (RoleBoxes). --}}
        <div class="row">
          @foreach($counters ?? [] as $c)
          <div class="col-md-3">
            <div class="small-box bg-aqua">
              {{-- Αριθμός + κατηγορία μαζί πάνω (π.χ. «0 Δωμάτια»)· η κατηγορία δεν ξαναγράφεται από κάτω. --}}
              <div class="inner"><h3 style="font-size:30px">{{ !empty($c['count_label']) ? $c['count_label'] : $c['count'].' '.$c['label'] }}</h3></div>
              <a href="{{ $c['url'] }}" class="small-box-footer">{{ __('panel.more_info') }} <i class="fa fa-arrow-circle-right"></i></a>
            </div>
          </div>
          @endforeach
        </div>
        @hasanyrole('Company/Products Owner|Accommodation/Rooms Owner|Venue/Events Owner|Group/Events Owner')
          @if(auth()->user()->currentMembership && auth()->user()->currentMembership->end_date > now())
            <p>{{ __('panel.you_have_an_active_subscription') }}</p>
            <p>{{ __('panel.plan') }} {{ auth()->user()->currentMembership->plan?->name }}</p>
            <p>{{ __('panel.start_date_2') }} {{ auth()->user()->currentMembership->start_date }}</p>
            <p>{{ __('panel.end_date_2') }} {{ auth()->user()->currentMembership->end_date }}</p>
            @if(\Carbon\Carbon::parse(auth()->user()->currentMembership->end_date)->diffInDays(now())<=7)<div class="alert alert-warning">{{__('panel.membership_expiring_soon')}} <a href="{{route('admin.my-membership')}}">{{__('panel.renew')}}</a></div>@endif
          @else
            <p>{{ __('panel.you_do_not_have_an_active_subscription') }}</p>
          @endif
        @endhasanyrole
      </div>
    </div>
  </section>
</div>
@endsection
