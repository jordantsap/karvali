<?php

use App\Http\Controllers\Admin\{AccommodationController, AccommodationTypeController};
use App\Http\Controllers\Owner\{AmenityController,
    ClubEventController,
    CompanyController,
    EventController,
    GroupController,
    ProductController,
    RoomController,
    RoomTypeController,
    VenueController};
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified','checkPlanAndExpiration'])
    ->name('owner')
    ->prefix('owner')
    ->as('owner.')->group(function () {

        Route::resource('companies', CompanyController::class);

        Route::resource('product-attributes', \App\Http\Controllers\Owner\ProductAttributeController::class);

        Route::resource('products', ProductController::class);

        Route::resource('accommodations', \App\Http\Controllers\Owner\AccommodationController::class);

        Route::resource('amenities', AmenityController::class);

        Route::resource('rooms', RoomController::class);

        Route::get('bookings', [\App\Http\Controllers\Owner\BookingController::class, 'index'])->name('bookings.index');
        Route::post('bookings/{booking}/confirm', [\App\Http\Controllers\Owner\BookingController::class, 'confirm'])->name('bookings.confirm');
        Route::post('bookings/{booking}/reject', [\App\Http\Controllers\Owner\BookingController::class, 'reject'])->name('bookings.reject');
        Route::post('bookings/{booking}/mark-paid', [\App\Http\Controllers\Owner\BookingController::class, 'markPaid'])->name('bookings.mark-paid');
        Route::post('bookings/{booking}/cancel', [\App\Http\Controllers\Owner\BookingController::class, 'cancel'])->name('bookings.cancel');

        Route::get('orders', [\App\Http\Controllers\Owner\OrderController::class, 'index'])->name('orders.index');
        Route::post('orders/{order}/confirm', [\App\Http\Controllers\Owner\OrderController::class, 'confirm'])->name('orders.confirm');
        Route::post('orders/{order}/ship', [\App\Http\Controllers\Owner\OrderController::class, 'ship'])->name('orders.ship');
        Route::post('orders/{order}/ready', [\App\Http\Controllers\Owner\OrderController::class, 'ready'])->name('orders.ready');
        Route::post('orders/{order}/complete', [\App\Http\Controllers\Owner\OrderController::class, 'complete'])->name('orders.complete');
        Route::post('orders/{order}/reject', [\App\Http\Controllers\Owner\OrderController::class, 'reject'])->name('orders.reject');
        Route::post('orders/{order}/cancel', [\App\Http\Controllers\Owner\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('orders/{order}/mark-paid', [\App\Http\Controllers\Owner\OrderController::class, 'markPaid'])->name('orders.mark-paid');

        Route::resource('room-types', RoomTypeController::class);

        Route::resource('venues', VenueController::class);

        Route::resource('groups', GroupController::class);

        Route::resource('events', EventController::class);

        Route::resource('attributes', \App\Http\Controllers\Owner\AttributeController::class);

        Route::resource('clubevents', ClubEventController::class);
    });

Route::prefix('manage')->as('admin.')->middleware(['auth'])->group(callback: function () {
    // Dashboard + payments info: every logged-in role (sidebar landing page).
    Route::get('/', 'Admin\HomeController@index');
    Route::get('dashboard', 'Admin\HomeController@index')->name('dashboard');
    Route::get('payments', 'Client\InformationController@PaymentsPage')->name('payments');
    Route::get('profile', 'Admin\ProfileController@show')->name('profile');
    Route::put('profile', 'Admin\ProfileController@update')->name('profile.update');
    Route::put('profile/password', 'Admin\ProfileController@updatePassword')->name('profile.password');
    Route::put('profile/email', 'Admin\ProfileController@updateEmail')->name('profile.email');

    // Blogger writes posts; Super-Admin/Admin manage them too.
    Route::middleware('role:Super-Admin|Admin|Blogger')->group(function () {
        Route::resource('posts', 'Admin\PostController');
    });

    // Roles/permissions are Super-Admin only (by site owner intent).
    Route::middleware('role:Super-Admin')->group(function () {
        Route::resource('roles', 'Admin\RoleController');
        Route::resource('permissions', 'Admin\PermissionController');
    });

    // Everything else in /manage is admin-only. Owners use /owner/*.
    Route::middleware('role:Super-Admin|Admin')->group(function () {
        Route::resource('adverts', 'Admin\AdvertController');
        Route::resource('users', 'Admin\UserController');
        Route::resource('photos', 'Admin\AlbumPhotoController');
        Route::resource('newsletters', 'Admin\NewsletterController');
        Route::resource('albums', 'Admin\AlbumController');
        Route::resource('groups', 'Admin\GroupController');
        Route::resource('events', 'Admin\EventController');
        Route::resource('companies', 'Admin\CompanyController');
        Route::resource('company-types', \App\Http\Controllers\Admin\CompanyTypeController::class);
        Route::resource('products', 'Admin\ProductController');
        Route::resource('attributes', \App\Http\Controllers\Admin\AttributeController::class);
        Route::resource('product-types', \App\Http\Controllers\Admin\ProductTypeController::class);
        Route::resource('fields', \App\Http\Controllers\Admin\FieldController::class);
        Route::resource('teams', 'Admin\GroupController');
        Route::resource('accommodation-types', AccommodationTypeController::class);
        Route::resource('accommodations', AccommodationController::class);
        Route::get('bookings', [\App\Http\Controllers\Admin\BookingController::class, 'index'])->name('bookings.index');
        Route::post('bookings/{booking}/confirm', [\App\Http\Controllers\Admin\BookingController::class, 'confirm'])->name('bookings.confirm');
        Route::post('bookings/{booking}/reject', [\App\Http\Controllers\Admin\BookingController::class, 'reject'])->name('bookings.reject');
        Route::post('bookings/{booking}/mark-paid', [\App\Http\Controllers\Admin\BookingController::class, 'markPaid'])->name('bookings.mark-paid');
        Route::post('bookings/{booking}/cancel', [\App\Http\Controllers\Admin\BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::get('orders', [\App\Http\Controllers\Admin\OrderController::class, 'index'])->name('orders.index');
        Route::post('orders/{order}/confirm', [\App\Http\Controllers\Admin\OrderController::class, 'confirm'])->name('orders.confirm');
        Route::post('orders/{order}/ship', [\App\Http\Controllers\Admin\OrderController::class, 'ship'])->name('orders.ship');
        Route::post('orders/{order}/ready', [\App\Http\Controllers\Admin\OrderController::class, 'ready'])->name('orders.ready');
        Route::post('orders/{order}/complete', [\App\Http\Controllers\Admin\OrderController::class, 'complete'])->name('orders.complete');
        Route::post('orders/{order}/reject', [\App\Http\Controllers\Admin\OrderController::class, 'reject'])->name('orders.reject');
        Route::post('orders/{order}/cancel', [\App\Http\Controllers\Admin\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('orders/{order}/mark-paid', [\App\Http\Controllers\Admin\OrderController::class, 'markPaid'])->name('orders.mark-paid');
    });
});

Route::get('/thankyou', 'Client\ConfirmationController@index')->name('confirmation.index');


//        Route::post('tmp-upload/', [\App\Http\Controllers\FilePondController::class, 'tmpUpload'])->name('tmpUpload');
//        Route::delete('tmp-delete', [\App\Http\Controllers\FilePondController::class,'tpmDelete'])->name('tmpDelete');

//        Route::get('user/{id}', 'UserController@showUser')->name('show.user');
