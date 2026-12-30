<?php
namespace Database\Seeders;
use App\Models\{Post, PostType};
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
class PostsTableSeeder extends Seeder {
    use DemoData;
    public function run() {
        $blogger = $this->demoOwner('blogger', ['Blogger']);
        $type = $this->typeId(PostType::class, 'Τοπικά νέα');
        foreach ([
            ['nea-apo-ti-nea-karvali', 'Νέα από τη Νέα Καρβάλη', 'Τι συμβαίνει αυτές τις μέρες στο χωριό μας.'],
            ['kalokairi-stin-paralia', 'Καλοκαίρι στην παραλία', 'Η παραλία της Καρβάλης γεμίζει κόσμο κάθε καλοκαίρι.'],
        ] as [$slug, $title, $desc]) {
            $this->demoItem(Post::class, $slug,
                ['user_id' => $blogger->id, 'post_type' => $type, 'active' => 1],
                ['title' => $title, 'description' => $desc]);
        }
    }
}
