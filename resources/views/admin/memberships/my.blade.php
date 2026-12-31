@extends(auth()->user() && \App\Services\HomeRedirect::isCustomerOnly(auth()->user()) ? 'layouts.main' : 'admin.layouts.app')
@section('content')
<div class="content-wrapper">
  <section class="content-header"><h1>{{ __('panel.my_membership') }}</h1></section>
  <section class="content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($membership && $daysLeft !== null && $daysLeft <= 7 && $daysLeft >= 0)<div class="alert alert-warning">{{ __('panel.membership_expiring_soon') }} ({{ $daysLeft }} {{ __('panel.days_left') }})</div>@endif
    @if($membership && $daysLeft !== null && $daysLeft < 0)<div class="alert alert-danger">{{ __('panel.membership_expired_label') }} · {{ __('panel.grace_until') }}: {{ $graceUntil?->format('d/m/Y') }}</div>@endif

    <div class="box box-primary"><div class="box-header with-border"><h3 class="box-title">{{ __('panel.current_membership') }}</h3></div>
      <div class="box-body">
        @if($membership)
          <div class="row">
            <div class="col-md-6"><table class="table table-bordered">
              <tr><th>{{ __('panel.plan') }}</th><td><strong>{{ $membership->plan?->name }}</strong>@if($membership->plan?->featured) <span class="label label-success">{{ __('panel.featured') }}</span>@endif</td></tr>
              <tr><th>{{ __('panel.membership_status') }}</th><td>{{ $membership->cancelled_at ? __('panel.membership_cancels_at_expiry') : __('panel.status_'.$membership->status) }}</td></tr>
              <tr><th>{{ __('panel.price_paid') }}</th><td>{{ number_format((float)($membership->price_snapshot ?? $membership->plan?->price ?? 0),2) }}€ · {{ __('panel.'.$membership->billing_period) }}</td></tr>
              <tr><th>{{ __('panel.start_date') }}</th><td>{{ $membership->start_date?->format('d/m/Y') }}</td></tr>
              <tr><th>{{ __('panel.end_date') }}</th><td>{{ $membership->end_date?->format('d/m/Y') }} ({{ max($daysLeft,0) }} {{ __('panel.days_left') }})</td></tr>
              <tr><th>{{ __('panel.next_billing') }}</th><td>{{ $nextBilling ? $nextBilling->format('d/m/Y') : __('panel.no_next_billing') }}</td></tr>
              <tr><th>{{ __('panel.grace_until') }}</th><td>{{ $graceUntil?->format('d/m/Y') }} ({{ (int)($membership->plan?->grace_days ?? 0) }} {{ __('panel.grace_days') }})</td></tr>
              <tr><th>{{ __('panel.auto_renew') }}</th><td>{{ $membership->auto_renew && !$membership->cancelled_at ? __('panel.yes') : __('panel.no') }} <span class="text-muted">{{ __('panel.auto_renew_note') }}</span></td></tr>
            </table></div>
            <div class="col-md-6"><table class="table table-bordered">
              <tr><th colspan="2">{{ __('panel.latest_payment') }}</th></tr>
              @if($latestPayment)
                <tr><th>{{ __('panel.amount') }}</th><td>{{ number_format((float)$latestPayment->amount,2) }}€</td></tr>
                <tr><th>{{ __('panel.payment_method') }}</th><td>{{ __('panel.pay_'.$latestPayment->method) }}</td></tr>
                <tr><th>{{ __('panel.payment_status') }}</th><td>{{ __('panel.status_'.$latestPayment->status) }}</td></tr>
                <tr><th>{{ __('panel.payment_date') }}</th><td>{{ $latestPayment->payment_date?->format('d/m/Y H:i') }}</td></tr>
                <tr><th>{{ __('panel.invoice_receipt') }}</th><td>{{ $latestPayment->invoice_number ?? __('panel.invoice_pending') }}</td></tr>
              @else<tr><td colspan="2">{{ __('panel.no_records') }}</td></tr>@endif
              <tr><th colspan="2">{{ __('panel.limits_usage') }}</th></tr>
              @foreach(['shops'=>'limit_shops','products'=>'limit_products','rooms'=>'limit_rooms','events'=>'limit_events'] as $k=>$limit)
                <tr><th>{{ __('panel.usage_'.$k) }}</th><td>{{ $usage[$k] }} / {{ $membership->plan?->$limit ?? __('panel.unlimited') }}</td></tr>
              @endforeach
              <tr><th>{{ __('panel.commission_products') }}</th><td>{{ number_format((float)($membership->plan?->commission_products ?? 0),2) }}%</td></tr>
              <tr><th>{{ __('panel.commission_rooms') }}</th><td>{{ number_format((float)($membership->plan?->commission_rooms ?? 0),2) }}%</td></tr>
            </table></div>
          </div>
          <form method="post" action="{{ route('admin.my-membership.auto-renew') }}" style="display:inline">@csrf
            <input type="hidden" name="auto_renew" value="{{ $membership->auto_renew ? 0 : 1 }}">
            <button class="btn btn-default">{{ $membership->auto_renew ? __('panel.auto_renew_off') : __('panel.auto_renew_on') }}</button>
          </form>
          @if(!$membership->cancelled_at)
          <form method="post" action="{{ route('admin.my-membership.cancel') }}" style="display:inline" onsubmit="return confirm('{{ __('panel.cancel_membership_confirm') }}')">@csrf
            <button class="btn btn-danger">{{ __('panel.cancel_membership') }}</button>
          </form>
          <span class="help-block">{{ __('panel.cancel_membership_note') }}</span>
          @endif
        @else
          <p>{{ __('panel.no_active_membership') }}</p>
        @endif
      </div>
    </div>

    <div class="box"><div class="box-header with-border"><h3 class="box-title">{{ __('panel.payment_history') }}</h3></div>
      <div class="box-body table-responsive">
        <table class="table table-bordered table-hover"><thead><tr>
          <th>{{ __('panel.payment_date') }}</th><th>{{ __('panel.plan') }}</th><th>{{ __('panel.amount') }}</th>
          <th>{{ __('panel.payment_method') }}</th><th>{{ __('panel.payment_status') }}</th><th>{{ __('panel.invoice_receipt') }}</th>
        </tr></thead><tbody>
        @forelse($payments as $pay)<tr>
          <td>{{ $pay->payment_date?->format('d/m/Y H:i') }}</td><td>{{ $pay->membership?->plan?->name }}</td>
          <td>{{ number_format((float)$pay->amount,2) }}€</td><td>{{ __('panel.pay_'.$pay->method) }}</td>
          <td>{{ __('panel.status_'.$pay->status) }}</td><td>{{ $pay->invoice_number ?? __('panel.invoice_pending') }}</td>
        </tr>@empty<tr><td colspan="6">{{ __('panel.no_records') }}</td></tr>@endforelse
        </tbody></table>
        <p class="help-block">{{ __('panel.invoice_note') }}</p>
      </div>
    </div>

    <div class="box"><div class="box-header with-border"><h3 class="box-title">{{ __('panel.choose_renewal') }} / {{ __('panel.upgrade_downgrade') }}</h3></div>
      <div class="box-body">
        <form method="post" action="{{ route('admin.my-membership.renew') }}">@csrf
          <div class="form-group"><label>{{ __('panel.plan') }}</label>
            <select name="plan_id" class="form-control">
              @foreach($plans as $p)<option value="{{ $p->id }}" @selected($membership && $membership->plan_id==$p->id)>{{ $p->name }} — {{ number_format((float) $p->price, 2) }}€ / {{ number_format((float) $p->yearly_price, 2) }}€@if($membership && $p->price > ($membership->plan?->price ?? 0)) ({{ __('panel.upgrade') }})@elseif($membership && $p->price < ($membership->plan?->price ?? 0)) ({{ __('panel.downgrade') }})@endif</option>@endforeach
            </select></div>
          <div class="form-group"><label>{{ __('panel.billing_period') }}</label>
            <select name="billing_period" class="form-control"><option value="monthly">{{ __('panel.monthly') }}</option><option value="yearly">{{ __('panel.yearly') }}</option></select></div>
          <div class="form-group"><label>{{ __('panel.payment_method') }}</label>
            <select name="payment_method" class="form-control"><option value="cash">{{ __('panel.pay_cash') }}</option><option value="bank_transfer">{{ __('panel.pay_bank_transfer') }}</option><option value="deposit_transfer">{{ __('panel.pay_deposit_transfer') }}</option></select></div>
          <p class="help-block">{{ __('panel.membership_pending_note') }} {{ __('panel.upgrade_downgrade_note') }}</p>
          <button class="btn btn-primary">{{ __('panel.renew') }}</button>
        </form>
      </div>
    </div>
  </section>
</div>
@endsection
