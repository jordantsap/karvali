<?php
namespace Database\Seeders;
use App\Models\{Accommodation, Amenity, Room, RoomType};
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
class RoomSeeder extends Seeder {
    use DemoData;
    public function run() {
        if (!Accommodation::whereTranslation('slug', 'xenodoxeio-thalassa')->exists())
            $this->call(AccommodationSeeder::class);
        $type = $this->typeId(RoomType::class, 'Δίκλινο');
        $amenities = Amenity::take(3)->pluck('id');
        $rooms = [['Δίκλινο με θέα θάλασσα', 55, 1, 2, 0], ['Τρίκλινο οικογενειακό', 70, 2, 2, 1],
                  ['Μονόκλινο ήσυχο', 35, 1, 1, 0], ['Δίκλινο με μπαλκόνι', 50, 1, 2, 0]];
        foreach (['xenodoxeio-thalassa', 'domatia-elia', 'spiti-karvali'] as $slug) {
            $acc = Accommodation::whereTranslation('slug', $slug)->first();
            if (!$acc) continue;
            foreach ($rooms as $i => [$title, $price, $beds, $adults, $kids]) {
                $room = $this->demoItem(Room::class, $slug . '-domatio-' . ($i + 1),
                    ['accommodation_id' => $acc->id, 'room_type_id' => $type, 'active' => 1,
                     'price' => $price, 'beds' => $beds, 'adults' => $adults, 'kids' => $kids,
                     'capacity' => $adults + $kids],
                    ['title' => $title . ' (' . $acc->translate('el')->title . ')',
                     'description' => 'Καθαρό δωμάτιο με μπάνιο, κλιματισμό και δωρεάν ασύρματο internet.']);
                if ($amenities->isNotEmpty()) $room->amenities()->syncWithoutDetaching($amenities);
            }
            $acc->forceFill(['total_rooms' => $acc->rooms()->where('active', 1)->count()])->save();
        }
    }
}
