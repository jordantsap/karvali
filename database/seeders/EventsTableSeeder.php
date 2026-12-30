<?php
namespace Database\Seeders;
use App\Models\{Event, Venue};
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
class EventsTableSeeder extends Seeder {
    use DemoData;
    public function run() {
        if (!Venue::whereTranslation('slug', 'plateia-neas-karvalis')->exists())
            $this->call(VenueSeeder::class);
        foreach (['plateia-neas-karvalis', 'paralia-karvalis'] as $i => $vslug) {
            $venue = Venue::whereTranslation('slug', $vslug)->first();
            if (!$venue) continue;
            $date = now()->addDays(14 + $i * 7);
            $this->demoItem(Event::class, 'ekdilosi-' . $vslug,
                ['venue_id' => $venue->id, 'user_id' => $venue->user_id, 'active' => 1,
                 'start_date' => $date->toDateString(), 'start_time' => '20:00',
                 'end_date' => $date->toDateString(), 'end_time' => '23:00',
                 'entrance' => 'Ελεύθερη', 'telephone' => '2510316002'],
                ['title' => 'Μουσική βραδιά στη Νέα Καρβάλη ' . ($i + 1),
                 'description' => 'Ζωντανή μουσική και τοπικά εδέσματα.', 'manager' => 'Διοργανωτής']);
        }
    }
}
