<?php
namespace App\Http\Controllers\Client;
use App\Http\Controllers\Controller;
use App\Services\HomeRedirect;

/** Μπροστινό dashboard αποκλειστικά για τον Customer. */
class AccountController extends Controller {
 public function index(){
  if (!HomeRedirect::isCustomerOnly(auth()->user())) {
   return redirect()->route('admin.dashboard');
  }
  $user = auth()->user();
  return view('front.my-account', [
   'user' => $user,
   'bookingsCount' => $user->bookings()->count(),
   'ordersCount' => $user->orders()->count(),
  ]);
 }
}
