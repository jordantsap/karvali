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
<script>
@if(Session::has('message'))
toastr.options.positionClass = 'toast-bottom-left';
toastr.options.timeOut = 5000;
toastr.options.extendedTimeOut = 400;
toastr.options.showMethod = 'slideDown','fadeIn';
toastr.options.hideMethod = 'slideUp','fadeOut';
toastr.options.showDuration = 600;
toastr.options.hideDuration = 600;
toastr.options.closeDuration = 400;
toastr.options.progressBar = true;

var type = "{{ Session::get('alert-type', 'info') }}";
switch(type){
    case 'info':
        toastr.info("{{ Session::get('message') }}");
        break;

    case 'warning':
        toastr.warning("{{ Session::get('message') }}");
        break;

    case 'success':
        toastr.success("{{ Session::get('message') }}");
        break;

    case 'error':
        toastr.error("{{ Session::get('message') }}");
        break;
    case 'danger':
        toastr.warning(@json(__('front.kapua_suite')), 'Turtle Bay Resort', 'dghsdfhsdhgd');
        break;

}
@endif
</script>

{{--    //     // initialize both timepickers at once--}}

{{--    //         // year, month, day and seconds are not important--}}

{{--    //         // items in the dropdown are separated by at interval minutes--}}

