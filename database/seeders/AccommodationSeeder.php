<?php
namespace Database\Seeders;
use App\Models\{Accommodation, AccommodationType};
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
class AccommodationSeeder extends Seeder {
    use DemoData;
    public function run() {
        $owner = $this->demoOwner('accommodationManager', ['Accommodation/Rooms Owner']);
        $type = $this->typeId(AccommodationType::class, 'Ξενοδοχείο');
        foreach ([
            ['xenodoxeio-thalassa', 'Ξενοδοχείο Θάλασσα', 'Οικογενειακό ξενοδοχείο κοντά στην παραλία της Νέας Καρβάλης, με ήσυχα δωμάτια και πρωινό.'],
            ['domatia-elia', 'Δωμάτια Ελιά', 'Άνετα ενοικιαζόμενα δωμάτια με αυλή και σκιά από ελιές, ιδανικά για οικογένειες.'],
            ['spiti-karvali', 'Σπίτι Καρβάλη', 'Παραδοσιακό σπίτι στο κέντρο του χωριού, κοντά σε ταβέρνες και καταστήματα.'],
        ] as [$slug, $title, $desc]) {
            $this->demoItem(Accommodation::class, $slug,
                ['user_id' => $owner->id, 'active' => 1, 'accommodation_type_id' => $type,
                 'telephone' => '2510316000', 'email' => $slug . '@example.test'],
                ['title' => $title, 'description' => $desc, 'manager' => 'Υπεύθυνος καταλύματος']);
        }
    }
}
