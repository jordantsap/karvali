@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
  <section class="content-header"><h1>{{ __('panel.memberships') }}</h1></section>
  <section class="content">
    <div class="box"><div class="box-body">
@include('partials.dashboard-filters', ['filterTotal' => $memberships->total()])<div class="table-responsive">
      <table class="table table-bordered table-hover"><thead><tr><th>{{ __('panel.users') }}</th><th>{{ __('panel.plan') }}</th><th>{{ __('panel.status') }}</th><th>{{ __('panel.end_date_2') }}</th><th></th></tr></thead><tbody>
      @forelse($memberships as $m)<tr><td>{{ $m->user?->username }} @if($m->user && $m->user->blocked_at)<span class="label label-danger">{{ __('panel.blocked') }}</span>@endif</td><td>{{ \App\Services\TranslationFallback::value($m->plan, 'name') }}</td><td>{{ $m->status }}</td><td>{{ $m->end_date }}</td><td style="white-space:nowrap">
        <form method="post" action="{{ route('admin.memberships.extend', $m) }}" style="display:inline">@csrf<input type="number" name="days" value="30" min="1" size="4"> <button class="btn btn-xs btn-primary">{{ __('panel.extend') }}</button></form>
        @if(auth()->user()->hasRole('Super-Admin') && $m->status !== 'cancelled')<form method="post" action="{{ route('admin.memberships.cancel', $m) }}" style="display:inline" onsubmit="return confirm('{{ __('panel.confirm_cancel_membership') }}')">@csrf<button class="btn btn-xs btn-warning">{{ __('panel.cancel_membership') }}</button></form>@endif
        @if($m->user)
          <a class="btn btn-xs btn-info" href="{{ route('admin.users.show', $m->user) }}">{{ __('panel.view_user') }}</a>
          @if(auth()->user()->hasRole('Super-Admin') && $m->user->id !== auth()->id() && !$m->user->hasRole('Super-Admin'))
            @if(!$m->user->blocked_at)<form method="post" action="{{ route('admin.membership-users.block', $m->user) }}" style="display:inline" onsubmit="return confirm('{{ __('panel.confirm_block_user') }}')">@csrf<button class="btn btn-xs btn-danger">{{ __('panel.block_user') }}</button></form>
            @else<form method="post" action="{{ route('admin.membership-users.unblock', $m->user) }}" style="display:inline">@csrf<button class="btn btn-xs btn-success">{{ __('panel.unblock_user') }}</button></form>@endif
            <form method="post" action="{{ route('admin.membership-users.destroy', $m->user) }}" style="display:inline" onsubmit="return confirm('{{ __('panel.confirm_delete_user') }}')">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">{{ __('panel.delete_user') }}</button></form>
          @endif
        @endif
      </td></tr>
      @empty<tr><td colspan="5">{{ __('panel.no_records') }}</td></tr>@endforelse
      </tbody></table></div>{{ $memberships->links() }}</div></div>
    <div class="box"><div class="box-header with-border"><h3 class="box-title">{{ __('panel.payments') }}</h3></div><div class="box-body"><div class="table-responsive">
      <table class="table table-bordered table-hover"><thead><tr><th>{{ __('panel.users') }}</th><th>{{ __('panel.amount') }}</th><th>{{ __('panel.method') }}</th><th>{{ __('panel.status') }}</th><th></th></tr></thead><tbody>
      @forelse($payments as $pay)<tr><td>{{ $pay->user?->username }}</td><td>{{ $pay->amount }}€</td><td>{{ $pay->method }}</td><td>{{ $pay->status }}</td><td>@if($pay->status !== 'paid')<form method="post" action="{{ route('admin.payments.confirm', $pay) }}">@csrf<button class="btn btn-xs btn-success">{{ __('panel.confirm_payment') }}</button></form>@endif</td></tr>
      @empty<tr><td colspan="5">{{ __('panel.no_records') }}</td></tr>@endforelse
      </tbody></table></div>{{ $payments->links() }}</div></div>
  </section>
</div>
@endsection
