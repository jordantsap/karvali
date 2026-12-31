<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\SafeUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
// Προφίλ συνδεδεμένου χρήστη: μόνο το δικό του, κανένα id από URL.
class ProfileController extends Controller {
    public function show(Request $request) {
        $user = $request->user();
        $counters = [
            ['label' => __('front.my_bookings'), 'count' => $user->bookings()->count(), 'url' => route('front.my-bookings')],
            ['label' => __('front.my_orders'), 'count' => $user->orders()->count(), 'url' => route('front.my-orders')],
        ];
        $listings = [
            ['Company/Products Owner', 'companies', 'owner.companies.index'], ['Company/Products Owner', 'products', 'owner.products.index'],
            ['Accommodation/Rooms Owner', 'accommodations', 'owner.accommodations.index'], ['Accommodation/Rooms Owner', 'rooms', 'owner.rooms.index'],
            ['Venue/Events Owner', 'venues', 'owner.venues.index'], ['Venue/Events Owner', 'events', 'owner.events.index'],
            ['Group/Events Owner', 'groups', 'owner.groups.index'], ['Blogger', 'posts', 'admin.posts.index'],
        ];
        foreach ($listings as [$role, $relation, $route]) {
            if ($user->hasRole($role)) $counters[] = ['label' => __('panel.' . $relation), 'count' => $user->$relation()->count(), 'url' => route($route)];
        }
        return view('admin.profile', ['user' => $user, 'counters' => $counters, 'membership' => $user->currentMembership]);
    }
    public function update(Request $request) {
        $user = $request->user();
        $data = $request->validate([
            'fullname' => 'nullable|string|max:255',
            'username' => ['required','string','max:255', Rule::unique('users','username')->ignore($user->id)],
            'tel' => 'nullable|string|max:50', 'mobile' => 'nullable|string|max:50',
            'avatar' => 'nullable|file|max:' . SafeUpload::MAX_KB,
        ]);
        unset($data['avatar']);
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $name = SafeUpload::filename($file);
            $dir = public_path('images/avatars');
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $file->move($dir, $name);
            if ($user->avatar && is_file($dir . '/' . basename($user->avatar))) @unlink($dir . '/' . basename($user->avatar));
            $data['avatar'] = $name;
        }
        $user->fill($data)->save();
        return back()->with('success', __('panel.profile_saved'));
    }
    public function updatePassword(Request $request) {
        $request->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:8|confirmed']);
        $request->user()->forceFill(['password' => Hash::make($request->password)])->save();
        $request->session()->regenerate();
        return back()->with('success', __('panel.password_changed'));
    }
    public function updateEmail(Request $request) {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'email' => ['required','email','max:255', Rule::unique('users','email')->ignore($user->id)],
        ]);
        // Χωρίς MustVerifyEmail ενεργοποίηση (κίνδυνος lockout παλιών owners):
        // το νέο email σημειώνεται μη επαληθευμένο για μελλοντική επαλήθευση.
        $user->forceFill(['email' => $data['email'], 'email_verified_at' => null])->save();
        return back()->with('success', __('panel.email_changed'));
    }
}
