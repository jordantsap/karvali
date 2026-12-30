 <footer class="main-footer">
    <div class="pull-right hidden-xs">
        <span>{{ __('panel.tel') }} <a href="tel:+306932728683">+30 6932728683</a>{{ __('panel.e_mail_2') }} <a href="mailto:jordantsap@hotmail.gr">jordantsap@hotmail.gr</a></span> <b>{{ __('panel.version') }}</b> <b>1.0</b>
    </div>
    <strong>{{ __('panel.copyright_copy_2016') }}{{ Carbon\carbon::now()->year }} <a href="https://www.facebook.com/JordanTsapanidis" target="_blank">Jordan Tsapanidis</a>.</strong> {{ __('panel.all_rights_reserved') }}
     <strong>
         <p>{{ __('panel.this_website_is_owned_by') }} <a href="https://www.facebook.com/NeaKarvaliGuide/" target="_blank">{{ __('front.nea_karvali_community') }}</a></p>
     </strong>

    @section('footerSection')
    @show
  </footer>
