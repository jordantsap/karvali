<?php
namespace Database\Seeders;
use App\Models\Venue;
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
class VenueSeeder extends Seeder {
    use DemoData;
    public function run() {
        $owner = $this->demoOwner('venueManager', ['Venue/Events Owner', 'Venue/Event Owner']);
        foreach ([
            ['plateia-neas-karvalis', 'Πλατεία Νέας Καρβάλης', 'Κεντρική πλατεία για εκδηλώσεις και πανηγύρια.'],
            ['paralia-karvalis', 'Παραλία Καρβάλης', 'Αμμώδης παραλία για καλοκαιρινές εκδηλώσεις.'],
        ] as [$slug, $title, $desc]) {
            $this->demoItem(Venue::class, $slug,
                ['user_id' => $owner->id, 'active' => 1, 'telephone' => '2510316002',
                 'email' => $slug . '@example.test'],
                ['title' => $title, 'description' => $desc, 'manager' => 'Υπεύθυνος χώρου']);
        }
    }
}
