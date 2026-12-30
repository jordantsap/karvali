<?php
namespace App\Console\Commands;
use App\Models\{Accommodation, Amenity, Room, RoomType};
use Illuminate\Console\Command;
// Μη καταστροφική διόρθωση: κάθε ενεργό κατάλυμα αποκτά τουλάχιστον 3 ενεργά δωμάτια.
class FixDemoRooms extends Command {
    protected $signature = 'demo:fix-rooms';
    protected $description = 'Ensure every active accommodation has at least 3 active rooms';
    public function handle(): int {
        $type = RoomType::first();
        if (!$type) { $this->error('Δεν υπάρχει τύπος δωματίου. Τρέξε πρώτα RoomTypeSeeder.'); return self::FAILURE; }
        $amenities = Amenity::take(3)->pluck('id');
        $created = 0; $activated = 0;
        foreach (Accommodation::where('active', 1)->get() as $acc) {
            $activated += $acc->rooms()->where(fn ($q) => $q->where('active', '!=', 1)->orWhereNull('active'))->update(['active' => 1]);
            $missing = 3 - $acc->rooms()->where('active', 1)->count();
            for ($i = 1; $i <= $missing; $i++) {
                $n = $acc->rooms()->count() + 1;
                $room = new Room();
                $room->forceFill(['accommodation_id' => $acc->id, 'room_type_id' => $type->id,
                    'active' => 1, 'price' => 45 + $n * 5, 'beds' => 1, 'adults' => 2,
                    'kids' => 0, 'capacity' => 2]);
                $t = $room->translateOrNew('el');
                $t->title = 'Δωμάτιο ' . $n . ' - ' . ($acc->translate('el')->title ?? ('Κατάλυμα ' . $acc->id));
                $t->slug = 'domatio-' . $acc->id . '-' . $n;
                $t->meta_description = $t->title; $t->meta_keywords = 'Νέα Καρβάλη';
                $t->description = 'Καθαρό δωμάτιο με μπάνιο και κλιματισμό.';
                $room->save(); // auto-translate observer γεμίζει το en
                if ($amenities->isNotEmpty()) $room->amenities()->syncWithoutDetaching($amenities);
                $created++;
            }
            $acc->forceFill(['total_rooms' => $acc->rooms()->where('active', 1)->count()])->save();
            $this->line($acc->id . ': ' . $acc->total_rooms . ' ενεργά δωμάτια');
        }
        $this->info("Έτοιμο. Δημιουργήθηκαν {$created} δωμάτια, ενεργοποιήθηκαν {$activated}.");
        return self::SUCCESS;
    }
}
