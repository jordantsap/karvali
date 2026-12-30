<?php
namespace Database\Seeders;
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
class MembershipSeeder extends Seeder {
    use DemoData;
    public function run() {
        // Ενεργές συνδρομές για τους demo owners, χωρίς διαγραφή υπαρχουσών.
        foreach (['accommodationManager', 'companyManager', 'venueManager', 'groupManager', 'blogger'] as $u) {
            $user = \App\Models\User::where('username', $u)->first();
            if ($user) $this->ensureMembership($user);
        }
    }
}
