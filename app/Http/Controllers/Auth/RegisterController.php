<?php

namespace App\Http\Controllers\Auth;

use App\Events\UserRegistered;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Providers\RouteServiceProvider;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Μόνο αυτοί οι ρόλοι επιτρέπονται στην αυτο-εγγραφή owner.
     * Super-Admin, Admin και Blogger δημιουργούνται μόνο από τον
     * κύριο χρήστη μέσα από το admin panel.
     */
    public const ALLOWED_REGISTRATION_ROLES = [
        'Company/Products Owner',
        'Accommodation/Rooms Owner',
        'Venue/Events Owner',
        'Group/Events Owner',
    ];

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Show the application registration form.
     *
     * @return \Illuminate\View\View
     */
    public function showRegistrationForm($membership_title = null)
    {
//        dd($membership_title);
        $roles = Role::whereIn('name', self::ALLOWED_REGISTRATION_ROLES)
//            ->withTranslation()
            ->get();
//        $memberships = Membership::get();
        $plans = Plan::forFront()->get();

        session(['membership_title'=>$membership_title]); return view('auth.admin.register', compact('roles','plans', 'membership_title'));
    }


    /**
     * Μετά την εγγραφή (auto-login) ο owner πάει στο dashboard.
     */
    protected function registered(Request $request, $user)
    {
        return redirect()->route('admin.dashboard');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        // Η φόρμα στέλνει role id. Επιτρέπουμε μόνο τα id που αντιστοιχούν
        // στα ονόματα της whitelist, ώστε role=1 (Super-Admin), role=2
        // (Admin), Blogger ή Customer να απορρίπτονται πάντα.
        $allowedRoleIds = Role::whereIn('name', self::ALLOWED_REGISTRATION_ROLES)
            ->pluck('id')
            ->all();

        return Validator::make($data, [
            'fullname' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'integer', Rule::in($allowedRoleIds)],
            'plan_id' => ['nullable', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'membership_title' => ['nullable', 'string', 'max:100'],
//            'membership_id' => [ 'required', 'integer'],
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
        // Δεύτερος έλεγχος ασφαλείας: ο ρόλος πρέπει να είναι στη whitelist.
        $role = Role::whereIn('name', self::ALLOWED_REGISTRATION_ROLES)
            ->find($data['role'] ?? null);
        if (! $role) {
            throw ValidationException::withMessages([
                'role' => [__('validation.in', ['attribute' => 'role'])],
            ]);
        }
        $user = User::create([
            'fullname' => $data['fullname'],
            'username' => $data['username'],
            'email' => $data['email'],
//            'plan_id' => $data['plan_id'],
            'password' => Hash::make($data['password']),
//            'role' => $data['role'],
//            'email_verified_at' => now(),
        ]);
        $user->assignRole($role->name);

        // Create subscription
//        $plan = Plan::find($data['plan_id']);
        $slug=$data['membership_title']??request('membership_title')??session('membership_title'); $plan=($data['plan_id']??null)?Plan::where('is_active',true)->find($data['plan_id']):($slug?Plan::whereTranslation('slug',$slug,'en')->where('is_active',true)->first():null); $plan=$plan?:Plan::whereTranslation('slug','free','en')->first()?:Plan::orderBy('price')->first(); if($plan){$paid=$plan->price>0; Membership::create(['user_id'=>$user->id,'plan_id'=>$plan->id,'start_date'=>now(),'end_date'=>now()->addDays(($paid?($plan->grace_days??7):$plan->duration)+(int)($plan->trial_days??0)),'status'=>'active','billing_period'=>'monthly','price_snapshot'=>$plan->price]);}
        // event(new Registered($user));
        // event(new UserRegistered($user));

        return $user;
    }
}
