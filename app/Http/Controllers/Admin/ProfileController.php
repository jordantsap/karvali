<?php
namespace App\Http\Controllers\Admin;
use App\Services\ChangeNotification;
use App\Http\Controllers\Controller;
use App\Services\SafeUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
// Προφίλ συνδεδεμένου χρήστη: μόνο το δικό του, κανένα id από URL.
class ProfileController extends Controller {
    public function show(Request $request) {
        $user = $request->user();
        // My Activity κουτιά μόνο στο Dashboard. Προφίλ: στοιχεία,
        // avatar, email, κωδικός, κατάσταση συνδρομής.
        return view('admin.profile', ['user' => $user, 'membership' => $user->currentMembership]);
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
        $beforeNotification = ChangeNotification::snapshot($user);
        $user->fill($data)->save();
        return back()->with(ChangeNotification::updated('profile', $beforeNotification, $user));
    }
    public function updatePassword(Request $request) {
        $request->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:8|confirmed']);
        $request->user()->forceFill(['password' => Hash::make($request->password)])->save();
        $request->session()->regenerate();
        return back()->with(ChangeNotification::payload(__('notifications.password_changed')));
    }
    public function updateEmail(Request $request) {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'email' => ['required','email','max:255', Rule::unique('users','email')->ignore($user->id)],
        ]);
        // Χωρίς MustVerifyEmail ενεργοποίηση (κίνδυνος lockout παλιών owners):
        // το νέο email σημειώνεται μη επαληθευμένο για μελλοντική επαλήθευση.
        $beforeNotification = ChangeNotification::snapshot($user);
        $user->forceFill(['email' => $data['email'], 'email_verified_at' => null])->save();
        return back()->with(ChangeNotification::updated('profile', $beforeNotification, $user, ['email']));
    }
}
