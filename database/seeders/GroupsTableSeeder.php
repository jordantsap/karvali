<?php
namespace Database\Seeders;
use App\Models\{Event, Group, GroupType};
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
class GroupsTableSeeder extends Seeder {
    use DemoData;
    public function run() {
        $owner = $this->demoOwner('groupManager', ['Group/Events Owner', 'Group/Event Owner']);
        $type = $this->typeId(GroupType::class, 'Πολιτιστικός σύλλογος');
        foreach ([
            ['politistikos-syllogos-karvalis', 'Πολιτιστικός Σύλλογος Καρβάλης'],
            ['syllogos-gynaikon-karvalis', 'Σύλλογος Γυναικών Καρβάλης'],
        ] as $i => [$slug, $title]) {
            $group = $this->demoItem(Group::class, $slug,
                ['user_id' => $owner->id, 'group_type' => $type, 'active' => 1,
                 'telephone' => '2510316003', 'email' => $slug . '@example.test'],
                ['title' => $title, 'description' => 'Σύλλογος που διοργανώνει δράσεις για το χωριό.',
                 'manager' => 'Πρόεδρος συλλόγου']);
            $date = now()->addDays(21 + $i * 7);
            $this->demoItem(Event::class, 'drasi-' . $slug,
                ['group_id' => $group->id, 'user_id' => $owner->id, 'active' => 1,
                 'start_date' => $date->toDateString(), 'start_time' => '18:00',
                 'end_date' => $date->toDateString(), 'end_time' => '21:00',
                 'entrance' => 'Ελεύθερη', 'telephone' => '2510316003'],
                ['title' => 'Εκδήλωση συλλόγου ' . ($i + 1),
                 'description' => 'Ανοιχτή εκδήλωση για όλους τους κατοίκους.', 'manager' => 'Διοργανωτής']);
        }
    }
}
