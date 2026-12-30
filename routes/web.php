<?php

use App\Http\Controllers\Client\AuthRequestController;
use App\Http\Controllers\Client\BookingController;
use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\unused\CalendarController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('lang/{language}', ['as' => 'lang.switch', 'uses' => 'LanguageController@switchLang']);

Route::get('search', 'SearchController@getresults')->name('searchresults');

Route::middleware(['guest'])->group(function() {

    Route::get('customer/register', [App\Http\Controllers\Client\AuthRequestController::class, 'create'])
        ->name('register.customer');

    Route::post('customer/register', [AuthRequestController::class,'store'])
        ->name('postregister.customer');

    Route::get('customer/login', [App\Http\Controllers\Client\LoginController::class,'showLoginForm'])
        ->name('userlogin');

    Route::post('customer/login', 'Client\LoginController@login')->name('postuserlogin');

    //Password reset routes
    Route::get('reset', 'Auth\ForgotPasswordController@showLinkRequestForm')
        ->name('guest.password.request');
    Route::post('email', 'Auth\ForgotPasswordController@sendResetLinkEmail')
        ->name('guest.password.email');
    Route::get('password/reset/{token}', 'Auth\ResetPasswordController@showResetForm')
        ->name('guest.password.reset');
    Route::post('password/reset', 'Auth\ResetPasswordController@reset')->name('password.update');
});
//VERIFY ROUTES
// Route::get('email/verify', 'Auth\VerificationController@show')->name('verification.notice');
// Route::get('email/verify/{id}', 'Auth\VerificationController@verify')->name('verification.verify');

Route::get('register/{membership_title?}', [App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register.member');

Auth::routes(['verify' => true]);

Route::post('logout', 'Auth\LoginController@logout')->name('logout');

// EMAIL RESEND ROUTES
Route::get('email/resend', 'Auth\VerificationController@resend')->name('verification.resend');

Route::post('subscribers', 'Client\SubscriberController@store')->name('subscribers.store')->middleware('throttle:5,1');
// Διαγραφή newsletter μόνο με signed σύνδεσμο (από email/admin).
Route::get('newsletters/unsubscribe/{newsletter}', 'Client\NewsletterController@unsubscribeConfirm')
    ->name('newsletters.unsubscribe')->middleware(['signed', 'throttle:10,1']);
Route::post('newsletters/unsubscribe/{newsletter}', 'Client\NewsletterController@unsubscribe')
    ->name('newsletters.unsubscribe.confirm')->middleware(['signed', 'throttle:10,1']);

Route::resource('comment', 'Client\CommentController');
Route::resource('like', 'Client\LikeController');
Route::resource('cart', CartController::class);
Route::post('clean-cart', 'Client\CartController@clean')->name('cart.clean');

Route::get('/checkout', 'Client\CheckoutController@index')->name('checkout.index');
Route::post('/checkout', 'Client\CheckoutController@store')->name('checkout.store')->middleware('throttle:10,1');
Route::get('/guestcheckout', 'Client\CheckoutController@index')->name('guestcheckout.index')->middleware('guest');
Route::get('/thankyou', 'Client\ConfirmationController@index')->name('confirmation.index');

Route::get('/rooms/available-dates', [CalendarController::class, 'getAvailableDates'])->name('available.rooms');

//---------------------------------------------------
Route::as('front.')->group(function () {

    Route::get('accommodations/', [\App\Http\Controllers\Client\AccommodationController::class, 'index'])->name('accommodations');
    Route::get('accommodations/{accommodation:slug}', [\App\Http\Controllers\Client\AccommodationController::class, 'show'])->name('accommodation.show');

    Route::get('accommodation-types/{slug}', [\App\Http\Controllers\Client\AccommodationController::class, 'category'])
        ->name('accommodation-types.show');
    Route::get('/accommodations/{accommodationId}/available-dates', 'AccommodationController@getAvailableDates')->name('accommodations.available-dates');

    Route::get('rooms', [\App\Http\Controllers\Client\RoomController::class, 'index'])->name('rooms');
    Route::get('rooms/{room:slug}', [\App\Http\Controllers\Client\RoomController::class, 'show'])->name('room.show');

    Route::redirect('/rooms/{room}/book', 'Client\BookingController@create')->name('bookings.create');

    Route::post('/rooms/{room}/book', [BookingController::class, 'store'])->name('bookings.store')->middleware('throttle:5,1');
    Route::get('/rooms/{room}/quote', [BookingController::class, 'quote'])->name('bookings.quote');
    Route::get('/rooms/{room}/blocked-dates', [BookingController::class, 'blockedDates'])->name('bookings.blocked-dates');
    Route::get('my-bookings', [BookingController::class, 'myBookings'])->middleware('auth')->name('my-bookings');
    Route::post('my-bookings/{booking}/cancel', [BookingController::class, 'cancelMine'])->middleware('auth')->name('my-bookings.cancel');
    Route::get('my-orders', [\App\Http\Controllers\Client\OrderController::class, 'myOrders'])->middleware('auth')->name('my-orders');
    Route::post('my-orders/{order}/cancel', [\App\Http\Controllers\Client\OrderController::class, 'cancelMine'])->middleware('auth')->name('my-orders.cancel');

    Route::get('accommodations/{accommodationId}/rooms/{room}', 'RoomController@show')->name('accommodation.room.show');

    Route::get('bookings', [BookingController::class, 'index'])->middleware(['auth', 'role:Super-Admin|Admin']);

    Route::resource('amenities', 'Client\CompanyController@index');

    Route::get('markets', 'Client\CompanyController@index')->name('companies');

    Route::get('market/{slug}', [\App\Http\Controllers\Client\CompanyController::class, 'show'])->name('company');

    Route::get('{product:slug}/product', [App\Http\Controllers\Client\ProductController::class, 'show'])->name('product');

    Route::get('products', [App\Http\Controllers\Client\ProductController::class, 'index'])->name('products');

    Route::get('venues', [App\Http\Controllers\Client\VenueController::class, 'index'])->name('venues');

    Route::get('venue/{slug}', [App\Http\Controllers\Client\VenueController::class, 'show'])->name('venue.show');

    Route::get('news', [App\Http\Controllers\Client\PostController::class, 'index'])->name('news');

    Route::get('post/{slug}', [App\Http\Controllers\Client\PostController::class, 'show'])->name('news.show');

    Route::get('{posttype}/news-type', 'Client\PostController@category')->name('posts-category');

    Route::get('{grouptype}/groups-type', 'Client\GroupController@category')->name('groups-category');

    Route::get('{companytype}/markets-type', 'Client\CompanyController@category')->name('companies-category');

    Route::get('{producttype}/products-type', [App\Http\Controllers\Client\ProductController::class, 'category'])->name('products-category');


    Route::get('events', 'Client\EventController@index')->name('events.index');
    Route::get('event/{event}', 'Client\EventController@show')->name('event.show');


    Route::get('groups', 'Client\GroupController@index')->name('groups');
    Route::get('group/{slug}', 'Client\GroupController@show')->name('group');

    Route::get('past-events', [App\Http\Controllers\Client\EventDatesController::class, 'pastevents'])->name('pastevents');
    Route::get('today-events', [App\Http\Controllers\Client\EventDatesController::class, 'todayevents'])->name('todayevents');
    Route::get('week-events', [App\Http\Controllers\Client\EventDatesController::class, 'weekevents'])->name('weekevents');
    Route::get('month-events', [App\Http\Controllers\Client\EventDatesController::class, 'monthevents'])->name('monthevents');
    Route::get('next-events', [App\Http\Controllers\Client\EventDatesController::class, 'upcomingevents'])->name('upcomingevents');

// HOME PAGE ROUTE
    Route::get('/', [App\Http\Controllers\HomeController::class, 'homepage'])->name('homepage');
});
