

<div class="container">
  <div id="pages">
    <div class="row">
      <div class="col-xs-12">

        <h1 class="text-center">{{__('cart.checkout')}}</h1>
        @include('cart.partials.checkout-steps', ['activeStep' => 2])
        <div class="divider"></div>
        
      </div>
      <div class="col-xs-6">
        <form id="checkout-form" action="{{ route('checkout.store') }}" method="POST" id="payment-form">
          {{ csrf_field() }}
          {{-- Παγίδα για robots: μένει κενό --}}
          <div style="display:none"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
          @if ($errors->has('cart'))<div class="alert alert-danger">{{ $errors->first('cart') }}</div>@endif
          <h2>{{__('cart.orderdetails')}}</h2>

          <div class="form-group{{ $errors->has('email') ? ' has-error' : '' }}">
            <label for="email">{{ __('front.email') }}</label>
            @if (auth()->user())
            <input type="email" class="form-control" id="email" name="email" value="{{ auth()->user()->email }}"  required>
            @else
            <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}"  required>
            @endif
          </div>
          <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
            <label for="name">{{__('cart.buyername')}}</label>
            @if ($errors->has('name'))
              <strong class="text-danger">{{ $errors->first('name') }}</strong>
            @endif
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}"  required>
          </div>

          <div class="form-group{{ $errors->has('city') ? ' has-error' : '' }}">
            <label for="city">{{__('cart.buyercity')}}</label>
            @if ($errors->has('city'))
              <strong class="text-danger">{{ $errors->first('city') }}</strong>
            @endif
            <input type="text" class="form-control" id="city" name="city" value="{{ old('city') }}">
          </div>

          <div class="form-group{{ $errors->has('province') ? ' has-error' : '' }}">
              <label for="province">{{__('cart.buyerarea')}}</label>
              @if ($errors->has('province'))
                <strong class="text-danger">{{ $errors->first('province') }}</strong>
              @endif
              <input type="text" class="form-control" id="province" name="province" value="{{ old('province') }}">
          </div>
          <!-- end half-form -->

          <div class="row">
            <div class="col-xs-12">
              <div class="form-group{{ $errors->has('address') ? ' has-error' : '' }}">
                <label for="address">{{__('cart.buyeraddress')}}</label>
                @if ($errors->has('address'))
                  <strong class="text-danger">{{ $errors->first('address') }}</strong>
                @endif
                <input type="text" class="form-control" id="address" name="address" value="{{ old('address') }}">
              </div>
          </div>
          </div>

          <div class="row">
            <div class="col-xs-6">
              <div class="form-group{{ $errors->has('postalcode') ? ' has-error' : '' }}">
                <label for="postalcode">{{__('cart.buyerareacode')}}</label>
                @if ($errors->has('postalcode'))
                  <strong class="text-danger">{{ $errors->first('postalcode') }}</strong>
                @endif
                <input type="text" class="form-control" id="postalcode" name="postalcode" value="{{ old('postalcode') }}">
              </div>
              </div>
              <div class="col-xs-6">
              <div class="form-group{{ $errors->has('phone') ? ' has-error' : '' }}">
                <label for="phone">{{__('cart.buyertelephone')}}</label>
                @if ($errors->has('phone'))
                  <strong class="text-danger">{{ $errors->first('phone') }}</strong>
                @endif
                <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone') }}"  required>
              </div>
            </div>
          </div>
          <!-- end half-form -->
          <div class="form-group{{ $errors->has('otherinfo') ? ' has-error' : '' }}">
            <label for="otherinfo">{{__('cart.buyerotherinfo')}}</label>
            @if ($errors->has('otherinfo'))
              <strong class="text-danger">{{ $errors->first('otherinfo') }}</strong>
            @endif
            <div class="input-group">
              <textarea name="otherinfo" id="otherinfo" class="form-control"
                rows="5">{{ old('otherinfo') }}</textarea>
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-info-sign"></span>
              </span>
            </div>
          </div>

          <div class="form-group{{ $errors->has('order_comment') ? ' has-error' : '' }}">
            <label for="order_comment">{{ __('product_options.order_comment') }}</label>
            <textarea name="order_comment" id="order_comment" class="form-control"
              rows="3" maxlength="2000">{{ old('order_comment') }}</textarea>
          </div>
          <div class="form-group">
            <label for="delivery_method">{{ __('front.delivery_method') }}</label>
            <select name="delivery_method" id="delivery_method" class="form-control">
              <option value="pickup" {{ old('delivery_method', $deliveryMethod ?? 'pickup') === 'pickup' ? 'selected' : '' }}>{{ __('front.pickup') }}</option>
              <option value="shipping" {{ old('delivery_method', $deliveryMethod ?? 'pickup') === 'shipping' ? 'selected' : '' }}>{{ __('front.shipping') }} (+{{ number_format($shippingCost ?? 0, 2) }} €)</option>
            </select>
          </div>
          <div class="form-group">
            <label for="payment_method">{{ __('front.payment_method') }}</label>
            <select name="payment_method" id="payment_method" class="form-control">
              <option value="cash_on_delivery" {{ old('payment_method', $paymentMethod ?? 'cash_on_delivery') === 'cash_on_delivery' ? 'selected' : '' }}>{{ __('front.cash_on_delivery') }}</option>
              <option value="bank_transfer" {{ old('payment_method', $paymentMethod ?? 'cash_on_delivery') === 'bank_transfer' ? 'selected' : '' }}>{{ __('front.bank_transfer') }}</option>
              <option value="deposit_transfer" {{ old('payment_method', $paymentMethod ?? 'cash_on_delivery') === 'deposit_transfer' ? 'selected' : '' }}>{{ __('front.deposit_transfer_shop') }}</option>
            </select>
          </div>
          <button type="submit" onclick="this.form.submit(); this.disabled=true; this.value='Sending…';" id="complete-order" class="btn btn-default btn-block">{{__('cart.sendorder')}}</button>
        </form>
      </div>

      <div class="col-xs-6">
        <h2>{{__('cart.costs')}}</h2>
          @include('cart.partials.shop-groups')
          @include('cart.partials.totals')
          <div class="divider"></div><br>

        <div class="row">
          @foreach (Cart::content() as $item)
          @php $dbProduct = ($productsById ?? collect())->get($item->id); @endphp
          <div class="col-xs-12">
            <div class="col-xs-6">
              <img src="{{ asset($dbProduct->logo ?? '') }}" class="img-responsive" alt="{{ __('front.item_alt') }}">
              <div class=""><br>
                <b>{{__('cart.productdescription')}}:</b></br>{{ Str::limit($dbProduct->description ?? '', 100) }}</div>
            </div>
            <div class="col-xs-6">
              <ul class="list-group">
                <li class="list-group-item">{{__('cart.productname')}}: {{ $dbProduct->title ?? $item->name }}
                  @include('cart.partials.line-options', ['display' => ($cartLines ?? [])[$item->rowId] ?? ['options' => [], 'comment' => null]])
                </li>
                <li class="list-group-item">{{__('cart.quantity')}}:
                  <select class="quantity" data-id="{{ $item->rowId }}">
                    <option {{ $item->qty == 1 ? 'selected' : '' }}>1</option>
                    <option {{ $item->qty == 2 ? 'selected' : '' }}>2</option>
                    <option {{ $item->qty == 3 ? 'selected' : '' }}>3</option>
                    <option {{ $item->qty == 4 ? 'selected' : '' }}>4</option>
                    <option {{ $item->qty == 5 ? 'selected' : '' }}>5</option>
                    <option {{ $item->qty == 6 ? 'selected' : '' }}>6</option>
                    <option {{ $item->qty == 7 ? 'selected' : '' }}>7</option>
                    <option {{ $item->qty == 8 ? 'selected' : '' }}>8</option>
                    <option {{ $item->qty == 9 ? 'selected' : '' }}>9</option>
                    <option {{ $item->qty == 10 ? 'selected' : '' }}>10</option>
                  </select>
                </li>
                @php $unitPrice = ($cartLines ?? [])[$item->rowId]['unit_price'] ?? ($dbProduct->price ?? 0); @endphp
                <li class="list-group-item">{{__('cart.price')}}: {{ number_format($unitPrice, 2) }} €</li>
                <li class="list-group-item">{{__('cart.subtotal')}}: {{ number_format($unitPrice * $item->qty, 2) }} €</li>
              </ul>
            </div>
            <!-- end checkout-table -->

          </div> <!--COL-XS-12-->

          <div class="col-xs-12"><br>

            <div class="col-xs-6">
              <form action="{{ route('cart.destroy', $item->rowId)}}" method="post">
                {{ csrf_field() }}
                {{ method_field('DELETE') }}
                <button type="submit" onclick="this.disabled=true;this.value='Sending, please wait...';this.form.submit();" class="btn btn-danger btn-block" value="{{ __('front.remove') }}">{{__('cart.remove')}}</button>
              </form>
            </div>
          </div>
          <div class="col-xs-12"><br>
            <div class="divider"></div><br>
          </div>
          @endforeach

          <div class="col-xs-12">
            <h2>{{__('cart.costs')}}</h2>
            <div class="">
              @include('cart.partials.totals')
              <div class="divider"></div><br>
            </div>
          </div>

        </div>
        <!-- end checkout-table -->

      </div>

    </div>
  <!-- end checkout-section -->
  </div>
</div>
<br>

<script>
(function () {
    var groups = @json($groups ?? []);
    var depositPercent = {{ $depositPercent ?? 30 }};
    var delivery = document.getElementById('delivery_method');
    var payment = document.getElementById('payment_method');
    if (!delivery || !payment) return;
    function round2(n) { return Math.round(n * 100) / 100; }
    function setAll(selector, value) {
        document.querySelectorAll(selector).forEach(function (el) { el.textContent = value.toFixed(2); });
    }
    function update() {
        var subtotal = 0, vat = 0, shipping = 0, total = 0, deposit = 0;
        groups.forEach(function (g) {
            var groupShipping = delivery.value === 'shipping' ? g.shipping : 0;
            var groupTotal = round2(g.subtotal + g.vat + groupShipping);
            subtotal += g.subtotal; vat += g.vat; shipping += groupShipping; total += groupTotal;
            if (payment.value === 'deposit_transfer') deposit += round2(groupTotal * depositPercent / 100);
        });
        setAll('[data-checkout-subtotal]', round2(subtotal));
        setAll('[data-checkout-vat]', round2(vat));
        setAll('[data-checkout-shipping]', round2(shipping));
        setAll('[data-checkout-total]', round2(total));
        setAll('[data-checkout-deposit]', round2(deposit));
        document.querySelectorAll('[data-checkout-deposit-row]').forEach(function (el) {
            el.style.display = payment.value === 'deposit_transfer' ? '' : 'none';
        });
    }
    delivery.addEventListener('change', update);
    payment.addEventListener('change', update);
    update();
})();
</script>
