<?php
namespace Database\Seeders;
use App\Models\{Company, Product, ProductType};
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
class ProductsTableSeeder extends Seeder {
    use DemoData;
    public function run() {
        if (!Company::whereTranslation('slug', 'pantopoleio-neas-karvalis')->exists())
            $this->call(CompaniesTableSeeder::class);
        $type = $this->typeId(ProductType::class, 'Τοπικά προϊόντα');
        $shop = Company::whereTranslation('slug', 'pantopoleio-neas-karvalis')->first();
        $cafe = Company::whereTranslation('slug', 'kafeneio-karvalis')->first();
        foreach ([
            [$shop, 'elaiolado-karvalis', 'Ελαιόλαδο Καρβάλης 1 λίτρο', 9.50, 'NK-OIL-1'],
            [$shop, 'meli-karvalis', 'Μέλι Καρβάλης 500 γραμμάρια', 7.00, 'NK-HON-500'],
            [$cafe, 'ellinikos-kafes', 'Ελληνικός καφές', 2.00, 'NK-COF-1'],
        ] as [$company, $slug, $title, $price, $sku]) {
            if (!$company) continue;
            $this->demoItem(Product::class, $slug,
                ['company_id' => $company->id, 'user_id' => $company->user_id,
                 'product_type' => $type, 'active' => 1, 'price' => $price, 'sku' => $sku, 'stock' => 20],
                ['title' => $title, 'description' => 'Τοπικό προϊόν από τη Νέα Καρβάλη.']);
        }
    }
}
