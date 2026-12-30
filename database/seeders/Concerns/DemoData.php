<?php
namespace Database\Seeders\Concerns;
use App\Models\{Membership, Plan, User};
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
// Βοηθητικά για demo δεδομένα σαν από φόρμες: owner χρήστης, ενεργή συνδρομή,
// ελληνικό κείμενο μόνο (el) ώστε ο auto-translate observer να γεμίσει το en.
trait DemoData {
    protected function demoOwner(string $username, array $roleNames): User {
        $user = User::where('username', $username)->first()
            ?? User::whereHas('roles', fn ($q) => $q->whereIn('name', $roleNames))->first();
        if (!$user) {
            $user = new User();
            $user->forceFill(['username' => $username, 'fullname' => $username, 'active' => 1,
                'email' => $username . '@example.test',
                'password' => Hash::make(Str::random(32)), 'email_verified_at' => now()])->save();
            $role = \App\Models\Role::whereIn('name', $roleNames)->first();
            if ($role) $user->roles()->syncWithoutDetaching([$role->id]);
        }
        $this->ensureMembership($user);
        return $user;
    }
    protected function ensureMembership(User $user): void {
        $plan = Plan::first();
        if (!$plan) return;
        Membership::updateOrCreate(['user_id' => $user->id, 'plan_id' => $plan->id],
            ['status' => 'active', 'start_date' => now()->subMonth(), 'end_date' => now()->addYear()]);
    }
    protected function typeId(string $model, string $greekTitle): int {
        $type = $model::first();
        if ($type) return $type->id;
        $type = new $model();
        $type->translateOrNew('el')->title = $greekTitle;
        $type->translateOrNew('el')->slug = Str::slug($greekTitle) ?: 'typos-' . Str::random(6);
        $type->save();
        return $type->id;
    }
    // updateOrCreate με βάση το ελληνικό slug: ξανατρέξιμο δεν διπλασιάζει.
    protected function demoItem(string $model, string $slug, array $attrs, array $el) {
        $item = $model::whereTranslation('slug', $slug)->first() ?: new $model();
        $item->forceFill($attrs);
        $t = $item->translateOrNew('el');
        foreach (array_merge(['slug' => $slug, 'meta_description' => $el['title'] ?? '',
            'meta_keywords' => 'Νέα Καρβάλη', 'description' => ''], $el) as $k => $v) $t->{$k} = $v;
        $item->save(); // saved observer: auto-translate el -> en
        return $item;
    }
}
