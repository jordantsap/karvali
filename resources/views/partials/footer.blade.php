<div id="footer">
	<div class="container">
		<div class="row">
			<div class="col-xs-8" id="copyright">
			<p>{{ __('front.website_ownership') }} <a href="https://www.facebook.com/NeaKarvaliGuide/" target="_blank">{{ __('front.nea_karvali_community') }}</a></p>
			<p>{{ config('app.name')}} {{ __('front.copyright') }}</p>
			</div>
			<div class="pull-right" id="totop">
					<button onclick='window.scrollTo({top: 0, behavior: "smooth"});' id="topbtn" title="{{ __('page.gototop') }}">{{ __('page.gototop') }}</button>
			</div>
		</div>
	</div>

</div>

<!-- Include all compiled plugins (below), or include individual files as needed -->

<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/bootstrap.min.js') }}"></script>
<script src="{{ asset('js/theme.js') }}"></script>

<script src="{{ asset('js/lightbox.min.js') }}"></script>

@yield('extra-js')

<script src="//cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<link rel="stylesheet" type="text/css" href="//cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
@include('partials.centered-toast')

{{--    //     // initialize both timepickers at once--}}

{{--    //         // year, month, day and seconds are not important--}}

{{--    //         // items in the dropdown are separated by at interval minutes--}}

