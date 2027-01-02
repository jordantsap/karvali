@php
    $shareUrl = request()->fullUrl();
    $shareTitle = config('app.name', 'Karvali');
    $encodedUrl = rawurlencode($shareUrl);
    $encodedTitle = rawurlencode($shareTitle);
@endphp
<nav class="karvali-social-share" aria-label="{{ __('front.share_page') }}">
    <a class="karvali-social-share__button karvali-social-share__button--facebook"
       href="https://www.facebook.com/sharer/sharer.php?u={{ $encodedUrl }}"
       target="_blank" rel="noopener noreferrer" data-social-share="facebook"
       title="{{ __('front.share_facebook') }}" aria-label="{{ __('front.share_facebook') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M13.5 21v-7h2.4l.4-3h-2.8V9.1c0-.9.3-1.5 1.6-1.5h1.3V4.9c-.3 0-1.1-.1-2-.1-2 0-3.4 1.2-3.4 3.5V11H8.5v3H11v7h2.5Z"/></svg>
    </a>
    <a class="karvali-social-share__button karvali-social-share__button--x"
       href="https://twitter.com/intent/tweet?url={{ $encodedUrl }}&amp;text={{ $encodedTitle }}"
       target="_blank" rel="noopener noreferrer" data-social-share="twitter"
       title="{{ __('front.share_twitter') }}" aria-label="{{ __('front.share_twitter') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M17.8 4h2.7l-6 6.8L21.5 20h-5.5l-4.3-5.6L6.7 20H4l6.4-7.3L3.6 4h5.7l3.9 5.1L17.8 4Zm-1 14.3h1.5L8.5 5.6H6.9l9.9 12.7Z"/></svg>
    </a>
    <a class="karvali-social-share__button karvali-social-share__button--linkedin"
       href="https://www.linkedin.com/sharing/share-offsite/?url={{ $encodedUrl }}"
       target="_blank" rel="noopener noreferrer" data-social-share="linkedin"
       title="{{ __('front.share_linkedin') }}" aria-label="{{ __('front.share_linkedin') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M6.9 8.6H4V20h2.9V8.6ZM5.4 7.3a1.7 1.7 0 1 0 0-3.4 1.7 1.7 0 0 0 0 3.4ZM20 13.4c0-3-1.6-4.9-4.2-4.9-1.4 0-2.3.7-2.8 1.4V8.6H10V20h3v-5.7c0-1.2.5-2 1.7-2 1.1 0 1.6.7 1.6 2V20H20v-6.6Z"/></svg>
    </a>
    <a class="karvali-social-share__button karvali-social-share__button--instagram"
       href="https://www.instagram.com/nea_karvali_gr/"
       target="_blank" rel="noopener noreferrer" data-social-follow="instagram"
       title="{{ __('front.follow_instagram') }}" aria-label="{{ __('front.follow_instagram') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="4" width="16" height="16" rx="4.5"/><circle cx="12" cy="12" r="3.6"/><circle cx="17.2" cy="6.8" r=".8" fill="currentColor" stroke="none"/></svg>
    </a>
</nav>
<style>
.karvali-social-share{position:fixed;left:0;top:35%;z-index:999;display:flex;flex-direction:column;gap:2px}
.karvali-social-share__button{display:flex;align-items:center;justify-content:center;width:48px;height:48px;color:#fff;border-radius:0 8px 8px 0;box-shadow:0 2px 8px rgba(0,0,0,.25);text-decoration:none}
.karvali-social-share__button svg{width:25px;height:25px;display:block}
.karvali-social-share__button:hover,.karvali-social-share__button:focus{color:#fff;text-decoration:none;filter:brightness(1.12);outline:3px solid #fff;outline-offset:-3px}
.karvali-social-share__button--facebook{background:#1877f2}
.karvali-social-share__button--x{background:#111}
.karvali-social-share__button--linkedin{background:#0a66c2}
.karvali-social-share__button--instagram{background:linear-gradient(45deg,#f9ce34,#ee2a7b,#6228d7)}
@media (max-width:767px){
 .karvali-social-share{top:auto;bottom:76px;left:8px;flex-direction:row}
 .karvali-social-share__button{width:44px;height:44px;border-radius:50%}
 .karvali-social-share__button svg{width:23px;height:23px}
}
</style>
