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

        // Επιλογές προϊόντος (e-food): ομάδες + επιλογές ανά προϊόν.
        Route::get('products/{product}/options', [\App\Http\Controllers\Owner\ProductOptionController::class, 'index'])->name('products.options.index');
        Route::post('products/{product}/options/groups', [\App\Http\Controllers\Owner\ProductOptionController::class, 'storeGroup'])->name('products.options.groups.store');
        Route::post('products/{product}/options/template', [\App\Http\Controllers\Owner\ProductOptionController::class, 'applyTemplate'])->name('products.options.template');
        Route::put('products/{product}/options/groups/{group}', [\App\Http\Controllers\Owner\ProductOptionController::class, 'updateGroup'])->name('products.options.groups.update');
        Route::delete('products/{product}/options/groups/{group}', [\App\Http\Controllers\Owner\ProductOptionController::class, 'destroyGroup'])->name('products.options.groups.destroy');
        Route::post('products/{product}/options/groups/{group}/options', [\App\Http\Controllers\Owner\ProductOptionController::class, 'storeOption'])->name('products.options.store');
        Route::put('products/{product}/options/{option}', [\App\Http\Controllers\Owner\ProductOptionController::class, 'updateOption'])->name('products.options.update');
        Route::delete('products/{product}/options/{option}', [\App\Http\Controllers\Owner\ProductOptionController::class, 'destroyOption'])->name('products.options.destroy');

        Route::resource('accommodations', \App\Http\Controllers\Owner\AccommodationController::class);

        Route::resource('amenities', AmenityController::class);

        Route::resource('rooms', RoomController::class);

        // B1-B3: εποχικές τιμές / έξτρα / πολιτική ανά δωμάτιο (owner ή Admin/Super-Admin).
        Route::get('rooms/{room}/pricing', [\App\Http\Controllers\Owner\RoomPricingController::class, 'index'])->name('rooms.pricing');
        Route::put('rooms/{room}/pricing/policy', [\App\Http\Controllers\Owner\RoomPricingController::class, 'updatePolicy'])->name('rooms.pricing.policy');
        Route::post('rooms/{room}/pricing/seasonal', [\App\Http\Controllers\Owner\RoomPricingController::class, 'storeSeasonal'])->name('rooms.pricing.seasonal.store');
        Route::put('rooms/{room}/pricing/seasonal/{seasonal}', [\App\Http\Controllers\Owner\RoomPricingController::class, 'updateSeasonal'])->name('rooms.pricing.seasonal.update');
        Route::delete('rooms/{room}/pricing/seasonal/{seasonal}', [\App\Http\Controllers\Owner\RoomPricingController::class, 'destroySeasonal'])->name('rooms.pricing.seasonal.destroy');
        Route::post('rooms/{room}/pricing/extras', [\App\Http\Controllers\Owner\RoomPricingController::class, 'storeExtra'])->name('rooms.pricing.extras.store');
        Route::put('rooms/{room}/pricing/extras/{extra}', [\App\Http\Controllers\Owner\RoomPricingController::class, 'updateExtra'])->name('rooms.pricing.extras.update');
        Route::delete('rooms/{room}/pricing/extras/{extra}', [\App\Http\Controllers\Owner\RoomPricingController::class, 'destroyExtra'])->name('rooms.pricing.extras.destroy');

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
        Route::get('pro-orders', [\App\Http\Controllers\Owner\ProOrderController::class, 'index'])->name('pro-orders.index');
        Route::get('pro-orders/poll', [\App\Http\Controllers\Owner\ProOrderController::class, 'poll'])->name('pro-orders.poll');
        Route::get('pro-orders/report', [\App\Http\Controllers\Owner\ProOrderController::class, 'report'])->name('pro-orders.report');
        Route::post('pro-orders/{order}/accept', [\App\Http\Controllers\Owner\ProOrderController::class, 'accept'])->name('pro-orders.accept');
        Route::post('pro-orders/{order}/status', [\App\Http\Controllers\Owner\ProOrderController::class, 'status'])->name('pro-orders.status');
        Route::get('pro-orders/{order}/print', [\App\Http\Controllers\Owner\ProOrderController::class, 'print'])->name('pro-orders.print');
        Route::put('pro-orders/companies/{company}/settings', [\App\Http\Controllers\Owner\ProOrderController::class, 'settings'])->name('pro-orders.settings');
        Route::post('pro-orders/products/{product}/sold-out', [\App\Http\Controllers\Owner\ProOrderController::class, 'soldOut'])->name('pro-orders.sold-out');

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
    // Personal account pages: Customer + every owner role (same account/email
    // can buy/book as a person). Blogger/Admin/Super-Admin without an
    // eligible role get 403 here.
    Route::middleware('role:Customer|Company/Products Owner|Accommodation/Rooms Owner|Venue/Events Owner|Group/Events Owner')->group(function () {
        Route::get('my-orders', [\App\Http\Controllers\Admin\CustomerDashboardController::class, 'myOrders'])->name('my-orders');
        Route::post('my-orders/{order}/cancel', [\App\Http\Controllers\Admin\CustomerDashboardController::class, 'cancelOrder'])->name('my-orders.cancel');
        Route::get('my-bookings', [\App\Http\Controllers\Admin\CustomerDashboardController::class, 'myBookings'])->name('my-bookings');
        Route::post('my-bookings/{booking}/cancel', [\App\Http\Controllers\Admin\CustomerDashboardController::class, 'cancelBooking'])->name('my-bookings.cancel');
    });
    Route::get('my-membership',[\App\Http\Controllers\Admin\MyMembershipController::class,'show'])->name('my-membership');
    Route::post('my-membership/cancel',[\App\Http\Controllers\Admin\MyMembershipController::class,'cancel'])->name('my-membership.cancel');
    Route::post('my-membership/auto-renew',[\App\Http\Controllers\Admin\MyMembershipController::class,'autoRenew'])->name('my-membership.auto-renew');
    Route::post('my-membership/renew',[\App\Http\Controllers\Admin\MyMembershipController::class,'renew'])->name('my-membership.renew');

    // Blogger writes posts; Super-Admin/Admin manage them too.
    Route::middleware('role:Super-Admin|Admin|Blogger')->group(function () {
        Route::resource('posts', 'Admin\PostController');
    });

    // Roles/permissions are Super-Admin only (by site owner intent).
    Route::middleware('role:Super-Admin')->group(function () {
        Route::resource('roles', 'Admin\RoleController');
        Route::resource('permissions', 'Admin\PermissionController');
        Route::get('plan-settings',[\App\Http\Controllers\Admin\PlanSettingsController::class,'index'])->name('plan-settings');
        Route::put('plan-settings',[\App\Http\Controllers\Admin\PlanSettingsController::class,'update'])->name('plan-settings.update');
        // Membership user block/unblock/delete/cancel: Super-Admin only.
        Route::post('memberships/{membership}/cancel',[\App\Http\Controllers\Admin\MembershipController::class,'cancel'])->name('memberships.cancel');
        Route::post('membership-users/{user}/block',[\App\Http\Controllers\Admin\MembershipController::class,'block'])->name('membership-users.block');
        Route::post('membership-users/{user}/unblock',[\App\Http\Controllers\Admin\MembershipController::class,'unblock'])->name('membership-users.unblock');
        Route::delete('membership-users/{user}',[\App\Http\Controllers\Admin\MembershipController::class,'deleteUser'])->name('membership-users.destroy');
    });

    // Everything else in /manage is admin-only. Owners use /owner/*.
    Route::middleware('role:Super-Admin|Admin')->group(function () {
        Route::resource('adverts', 'Admin\AdvertController');
        Route::resource('users', 'Admin\UserController');
        Route::get('memberships',[\App\Http\Controllers\Admin\MembershipController::class,'index'])->name('memberships.index');
        Route::post('memberships/{membership}/extend',[\App\Http\Controllers\Admin\MembershipController::class,'extend'])->name('memberships.extend');
        Route::post('membership-payments/{payment}/confirm',[\App\Http\Controllers\Admin\MembershipController::class,'confirmPayment'])->name('payments.confirm');
        Route::resource('newsletters', 'Admin\NewsletterController');
        Route::resource('groups', 'Admin\GroupController');
        Route::resource('events', 'Admin\EventController');
        Route::resource('companies', 'Admin\CompanyController');
        Route::resource('company-types', \App\Http\Controllers\Admin\CompanyTypeController::class);
        Route::resource('products', 'Admin\ProductController');
        // Επιλογές προϊόντος (e-food) και από το admin panel.
        Route::get('products/{product}/options', [\App\Http\Controllers\Owner\ProductOptionController::class, 'index'])->name('products.options.index');
        Route::post('products/{product}/options/groups', [\App\Http\Controllers\Owner\ProductOptionController::class, 'storeGroup'])->name('products.options.groups.store');
        Route::post('products/{product}/options/template', [\App\Http\Controllers\Owner\ProductOptionController::class, 'applyTemplate'])->name('products.options.template');
        Route::put('products/{product}/options/groups/{group}', [\App\Http\Controllers\Owner\ProductOptionController::class, 'updateGroup'])->name('products.options.groups.update');
        Route::delete('products/{product}/options/groups/{group}', [\App\Http\Controllers\Owner\ProductOptionController::class, 'destroyGroup'])->name('products.options.groups.destroy');
        Route::post('products/{product}/options/groups/{group}/options', [\App\Http\Controllers\Owner\ProductOptionController::class, 'storeOption'])->name('products.options.store');
        Route::put('products/{product}/options/{option}', [\App\Http\Controllers\Owner\ProductOptionController::class, 'updateOption'])->name('products.options.update');
        Route::delete('products/{product}/options/{option}', [\App\Http\Controllers\Owner\ProductOptionController::class, 'destroyOption'])->name('products.options.destroy');
        Route::resource('attributes', \App\Http\Controllers\Admin\AttributeController::class);
        Route::resource('product-types', \App\Http\Controllers\Admin\ProductTypeController::class);
        // Πρότυπο ερωτήσεων παραγγελίας ανά κατηγορία (E1b), Super-Admin/Admin.
        Route::get('product-types/{productType}/options', [\App\Http\Controllers\Admin\ProductTypeController::class, 'options'])->name('product-types.options.index');
        Route::post('product-types/{productType}/options/groups', [\App\Http\Controllers\Admin\ProductTypeController::class, 'storeTemplateGroup'])->name('product-types.options.groups.store');
        Route::put('product-types/{productType}/options/groups/{group}', [\App\Http\Controllers\Admin\ProductTypeController::class, 'updateTemplateGroup'])->name('product-types.options.groups.update');
        Route::delete('product-types/{productType}/options/groups/{group}', [\App\Http\Controllers\Admin\ProductTypeController::class, 'destroyTemplateGroup'])->name('product-types.options.groups.destroy');
        Route::post('product-types/{productType}/options/groups/{group}/options', [\App\Http\Controllers\Admin\ProductTypeController::class, 'storeTemplateOption'])->name('product-types.options.store');
        Route::put('product-types/{productType}/options/{option}', [\App\Http\Controllers\Admin\ProductTypeController::class, 'updateTemplateOption'])->name('product-types.options.update');
        Route::delete('product-types/{productType}/options/{option}', [\App\Http\Controllers\Admin\ProductTypeController::class, 'destroyTemplateOption'])->name('product-types.options.destroy');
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
