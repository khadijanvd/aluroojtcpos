@php
$code = strtolower($system_currency->code);
@endphp

<div class="col-md-4">
	<form action="{{action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'confirm'], [$package->id])}}" method="POST">
	 	{{ csrf_field() }}
	 	<input type="hidden" name="gateway" value="{{$k}}">
	 	<input type="hidden" name="price" value="{{$package->price}}">
		<input type="hidden" name="coupon_code" value="{{request()->get('code') ?? null}}">
		<script
		        src="https://checkout.stripe.com/checkout.js" class="stripe-button"
		        data-key="{{env('STRIPE_PUB_KEY')}}"
		        data-amount="@if(in_array($code, ['bif','clp','djf','gnf','jpy','kmf','krw','mga','pyg','rwf','ugx','vnd','vuv','xaf','xof','xpf'])) {{$package->price}} @else {{$package->price*100}} @endif"
		        data-name="{{env('APP_NAME')}}"
		        data-description="{{$package->name}}"
		        data-image="https://stripe.com/img/documentation/checkout/marketplace.png"
		        data-locale="auto"
		        data-currency="{{$code}}">
		</script>
	</form>
	<br>
	<img class="col-md-3 col-xs-3" src="{{ asset('img/amex.svg') }}">
	<img class="col-md-3 col-xs-3" src="{{ asset('img/visa.svg') }}">
	<img class="col-md-3 col-xs-3" src="{{ asset('img/mastercard.svg') }}">
	<img class="col-md-3 col-xs-3" src="{{ asset('img/discover.svg') }}">
</div>
<br class="visible-xs"><br class="visible-xs">
<div class="col-md-4">
	<form action="{{action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'pay_stripe_fpx'], [$package->id])}}" method="POST">
		{{ csrf_field() }}
		<input type="hidden" name="gateway" value="{{$k}}_fpx">
		<input type="hidden" name="price" value="{{$package->price}}">
	   	<input type="hidden" name="coupon_code" value="{{request()->get('code') ?? null}}">
		<button type="submit" class="form-control btn btn-default"> 
			<img class="img-responsive" style="height:23px;margin-top: -1%;margin-left: 35%;" src="{{ asset('img/fpx.svg') }}">
		</button>
   </form>
</div>
<br class="visible-xs">
<div class="col-md-4">
	<form action="{{action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'pay_stripe_grabpay'], [$package->id])}}" method="POST">
		{{ csrf_field() }}
		<input type="hidden" name="gateway" value="{{$k}}_fpx">
		<input type="hidden" name="price" value="{{$package->price}}">
	   	<input type="hidden" name="coupon_code" value="{{request()->get('code') ?? null}}">
		<button type="submit" class="form-control btn btn-default">
			<img class="img-responsive" style="height:23px;margin-top: -1%;margin-left: 35%;" src="{{ asset('img/grabpay.svg') }}">
		</button>
   </form>
</div>