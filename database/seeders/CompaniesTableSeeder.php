<?php
namespace Database\Seeders;
use App\Models\{Company, CompanyType};
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
class CompaniesTableSeeder extends Seeder {
    use DemoData;
    public function run() {
        $owner = $this->demoOwner('companyManager', ['Company/Products Owner']);
        $type = $this->typeId(CompanyType::class, 'Κατάστημα');
        foreach ([
            ['kafeneio-karvalis', 'Καφενείο της Καρβάλης', 'Παραδοσιακό καφενείο με ελληνικό καφέ και γλυκά.'],
            ['pantopoleio-neas-karvalis', 'Παντοπωλείο Νέας Καρβάλης', 'Τοπικά προϊόντα, λάδι, μέλι και είδη πρώτης ανάγκης.'],
        ] as [$slug, $title, $desc]) {
            $this->demoItem(Company::class, $slug,
                ['user_id' => $owner->id, 'company_type' => $type, 'active' => 1, 'delivery' => 'Όχι',
                 'telephone' => '2510316001', 'email' => $slug . '@example.test'],
                ['title' => $title, 'description' => $desc, 'manager' => 'Υπεύθυνος καταστήματος']);
        }
    }
}
