<?php
namespace App\Services;

/**
 * Πού πάει ο χρήστης μετά τη σύνδεση:
 * - μόνο Customer -> μπροστινό dashboard πελάτη (/my-account)
 * - όλοι οι άλλοι ρόλοι -> backend dashboard, με το μενού του ρόλου τους
 */
class HomeRedirect {
 public static function isCustomerOnly($user): bool {
  return $user && method_exists($user,'hasRole') && $user->hasRole('Customer') && $user->roles()->count()===1;
 }
 public static function routeName($user): string {
  return self::isCustomerOnly($user) ? 'front.my-account' : 'admin.dashboard';
 }
 public static function redirect($user){ return redirect()->route(self::routeName($user)); }
}
