<div class="form-group">
    <label>{{ __('front.payment_method') }}</label>
    <select name="payment_method" class="form-control">
        <option value="cash_on_arrival">{{ __('front.cash_on_arrival') }}</option>
        <option value="bank_transfer">{{ __('front.bank_transfer') }}</option>
        <option value="deposit_transfer">{{ __('front.deposit_transfer') }}</option>
    </select>
</div>
<p data-booking-quote style="font-weight:bold"></p>
