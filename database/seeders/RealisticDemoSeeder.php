<?php
namespace Database\Seeders;

use App\Models\{Accommodation, AccommodationType, Booking, Company, CompanyType, Event, Group, GroupType, Membership, Order, Payment, Plan, Post, PostType, Product, ProductType, Role, Room, RoomType, User, Venue};
use Database\Seeders\Concerns\DemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Ρεαλιστικά demo δεδομένα για έλεγχο admin/owner/front.
 * Ασφαλές: ΔΕΝ κάνει truncate/delete, idempotent (ξανατρέξιμο δεν διπλασιάζει),
 * ελληνικά κείμενα (el) ώστε ο auto-translate observer να γεμίσει το en.
 * Τρέξιμο: php artisan db:seed --class=RealisticDemoSeeder
 */
class RealisticDemoSeeder extends Seeder
{
    use DemoData;

    public function run()
    {
        $this->call(PlanSeeder::class);
        $users = $this->users();

        // Βασικά demo (3 καταλύματα, 2 καταστήματα κ.λπ.) από τους υπάρχοντες seeders.
        $this->call([AccommodationSeeder::class, RoomSeeder::class, CompaniesTableSeeder::class,
            ProductsTableSeeder::class, VenueSeeder::class, EventsTableSeeder::class,
            GroupsTableSeeder::class, PostsTableSeeder::class]);

        $this->moreListings($users);
        $this->bookings($users['customer']);
        $this->orders($users['customer']);
        $this->membershipsAndPayments($users);

        $this->command?->info('Realistic demo έτοιμο: χρήστες όλοι οι ρόλοι, έως 5 ανά κατηγορία, κρατήσεις/παραγγελίες/συνδρομές σε διάφορες καταστάσεις.');
    }

    /** Ένας χρήστης ανά ρόλο (8 ρόλοι). Υπάρχων χρήστης δεν αλλάζει κωδικό. */
    private function users(): array
    {
        $password = env('SEED_ADMIN_PASSWORD') ?: Str::random(16);
        $defs = [
            'super' => ['demoSuperAdmin', 'Super-Admin', 'Διαχειριστής Συστήματος'],
            'admin' => ['demoAdmin', 'Admin', 'Μαρία Παπαδοπούλου'],
            'company' => ['companyManager', 'Company/Products Owner', 'Γιώργος Καραγιάννης'],
            'accommodation' => ['accommodationManager', 'Accommodation/Rooms Owner', 'Ελένη Δημητρίου'],
            'venue' => ['venueManager', 'Venue/Events Owner', 'Νίκος Αθανασίου'],
            'group' => ['groupManager', 'Group/Events Owner', 'Άννα Κωνσταντίνου'],
            'blogger' => ['blogger', 'Blogger', 'Κώστας Μιχαηλίδης'],
            'customer' => ['customer', 'Customer', 'Σοφία Νικολαΐδου'],
        ];
        $created = false;
        $users = [];
        foreach ($defs as $key => [$username, $roleName, $fullname]) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $user = User::where('username', $username)->first();
            if (!$user) {
                $user = new User();
                $user->forceFill(['username' => $username, 'fullname' => $fullname, 'active' => 1,
                    'email' => $username . '@example.test', 'tel' => '2510316000', 'mobile' => '6900000000',
                    'password' => Hash::make($password), 'email_verified_at' => now()])->save();
                $created = true;
            }
            $user->roles()->syncWithoutDetaching([$role->id]);
            $users[$key] = $user;
        }
        if ($created && !env('SEED_ADMIN_PASSWORD')) {
            $this->command?->warn('Demo χρηστών κωδικός (μία φορά, μόνο νέοι χρήστες): ' . $password);
        }
        return $users;
    }

    /** Συμπλήρωση έως 5 ανά κατηγορία καταχωρίσεων. */
    private function moreListings(array $users): void
    {
        $companyType = $this->typeId(CompanyType::class, 'Κατάστημα');
        foreach ([
            ['taverna-kyra-maria', 'Ταβέρνα Κυρά Μαρία', 'Σπιτικά φαγητά και ψητά της ώρας.'],
            ['fournos-karvalis', 'Φούρνος Καρβάλης', 'Φρέσκο ψωμί και γλυκά κάθε πρωί.'],
            ['mini-market-thalassa', 'Μίνι Μάρκετ Θάλασσα', 'Είδη πρώτης ανάγκης κοντά στην παραλία.'],
        ] as [$slug, $title, $desc]) {
            $this->demoItem(Company::class, $slug,
                ['user_id' => $users['company']->id, 'company_type' => $companyType, 'active' => 1,
                 'delivery' => 'Ναι', 'telephone' => '2510316010', 'email' => $slug . '@example.test'],
                ['title' => $title, 'description' => $desc, 'manager' => 'Υπεύθυνος καταστήματος']);
        }

        $productType = $this->typeId(ProductType::class, 'Τοπικά προϊόντα');
        foreach ([
            ['fournos-karvalis', 'choriatiko-psomi', 'Χωριάτικο ψωμί 1 κιλό', 3.20, 'NK-BRD-1', 15],
            ['taverna-kyra-maria', 'mpifteki-merida', 'Μπιφτέκι μερίδα με πατάτες', 9.00, 'NK-FOOD-1', 10],
        ] as [$cslug, $slug, $title, $price, $sku, $stock]) {
            $company = Company::whereTranslation('slug', $cslug)->first();
            if (!$company) continue;
            $this->demoItem(Product::class, $slug,
                ['company_id' => $company->id, 'user_id' => $company->user_id, 'product_type' => $productType,
                 'active' => 1, 'price' => $price, 'sku' => $sku, 'stock' => $stock],
                ['title' => $title, 'description' => 'Φρέσκο τοπικό προϊόν από τη Νέα Καρβάλη.']);
        }

        $accType = $this->typeId(AccommodationType::class, 'Ξενοδοχείο');
        $roomType = $this->typeId(RoomType::class, 'Δίκλινο');
        foreach ([
            ['villa-ammos', 'Βίλα Άμμος', 'Βίλα με κήπο και θέα στη θάλασσα.', 85],
            ['studio-limani', 'Στούντιο Λιμάνι', 'Μικρό στούντιο δίπλα στο λιμάνι.', 40],
        ] as [$slug, $title, $desc, $price]) {
            $acc = $this->demoItem(Accommodation::class, $slug,
                ['user_id' => $users['accommodation']->id, 'active' => 1, 'accommodation_type_id' => $accType,
                 'telephone' => '2510316011', 'email' => $slug . '@example.test'],
                ['title' => $title, 'description' => $desc, 'manager' => 'Υπεύθυνος καταλύματος']);
            $this->demoItem(Room::class, $slug . '-domatio-1',
                ['accommodation_id' => $acc->id, 'room_type_id' => $roomType, 'active' => 1,
                 'price' => $price, 'beds' => 1, 'adults' => 2, 'kids' => 0, 'capacity' => 2],
                ['title' => 'Δίκλινο (' . $title . ')', 'description' => 'Καθαρό δωμάτιο με μπάνιο και κλιματισμό.']);
            $acc->forceFill(['total_rooms' => $acc->rooms()->where('active', 1)->count()])->save();
        }

        foreach ([
            ['limani-neas-karvalis', 'Λιμάνι Νέας Καρβάλης', 'Μικρό λιμάνι με ψαροκάικα.'],
            ['ekklisia-agios-georgios', 'Εκκλησία Αγίου Γεωργίου', 'Κεντρική εκκλησία του χωριού.'],
            ['gipedo-karvalis', 'Γήπεδο Καρβάλης', 'Γήπεδο για αγώνες και γιορτές.'],
        ] as $i => [$slug, $title, $desc]) {
            $venue = $this->demoItem(Venue::class, $slug,
                ['user_id' => $users['venue']->id, 'active' => 1, 'telephone' => '2510316012',
                 'email' => $slug . '@example.test'],
                ['title' => $title, 'description' => $desc, 'manager' => 'Υπεύθυνος χώρου']);
            $date = now()->addDays(10 + $i * 9);
            $this->demoItem(Event::class, 'ekdilosi-' . $slug,
                ['venue_id' => $venue->id, 'user_id' => $users['venue']->id, 'active' => 1,
                 'start_date' => $date->toDateString(), 'start_time' => '19:00',
                 'end_date' => $date->toDateString(), 'end_time' => '22:00',
                 'entrance' => 'Ελεύθερη', 'telephone' => '2510316012'],
                ['title' => 'Εκδήλωση στο ' . $title, 'description' => 'Ανοιχτή εκδήλωση για κατοίκους και επισκέπτες.', 'manager' => 'Διοργανωτής']);
        }

        $groupType = $this->typeId(GroupType::class, 'Πολιτιστικός σύλλογος');
        foreach ([
            ['athlitikos-syllogos-karvalis', 'Αθλητικός Σύλλογος Καρβάλης'],
            ['syllogos-alieon-karvalis', 'Σύλλογος Αλιέων Καρβάλης'],
            ['chorodia-karvalis', 'Χορωδία Καρβάλης'],
        ] as $i => [$slug, $title]) {
            $group = $this->demoItem(Group::class, $slug,
                ['user_id' => $users['group']->id, 'group_type' => $groupType, 'active' => 1,
                 'telephone' => '2510316013', 'email' => $slug . '@example.test'],
                ['title' => $title, 'description' => 'Κλαμπ (σύλλογος) με δράσεις για το χωριό.', 'manager' => 'Πρόεδρος']);
            $date = now()->addDays(12 + $i * 8);
            $this->demoItem(Event::class, 'drasi-' . $slug,
                ['group_id' => $group->id, 'user_id' => $users['group']->id, 'active' => 1,
                 'start_date' => $date->toDateString(), 'start_time' => '18:00',
                 'end_date' => $date->toDateString(), 'end_time' => '20:00',
                 'entrance' => 'Ελεύθερη', 'telephone' => '2510316013'],
                ['title' => 'Δράση: ' . $title, 'description' => 'Συνάντηση μελών και φίλων του συλλόγου.', 'manager' => 'Διοργανωτής']);
        }

        $postType = $this->typeId(PostType::class, 'Τοπικά νέα');
        foreach ([
            ['panigiri-stin-plateia', 'Πανηγύρι στην πλατεία', 'Το ετήσιο πανηγύρι του χωριού πλησιάζει.'],
            ['psarades-tou-limaniou', 'Οι ψαράδες του λιμανιού', 'Ιστορίες από τα καΐκια της Καρβάλης.'],
            ['chodros-kai-elies', 'Ελιές και λάδι', 'Η συγκομιδή της ελιάς ξεκίνησε.'],
        ] as [$slug, $title, $desc]) {
            $this->demoItem(Post::class, $slug,
                ['user_id' => $users['blogger']->id, 'post_type' => $postType, 'active' => 1],
                ['title' => $title, 'description' => $desc]);
        }
    }

    /** 5 κρατήσεις, διάφορες καταστάσεις/πληρωμές. Κλειδί idempotency: demo email. */
    private function bookings(User $customer): void
    {
        $rooms = Room::where('active', 1)->orderBy('id')->take(5)->get();
        $defs = [
            ['Pending', 'cash_on_arrival', 'unpaid', 0, 7, 2],
            ['Confirmed', 'deposit_transfer', 'deposit_paid', null, 14, 3],
            ['Confirmed', 'bank_transfer', 'paid', null, 21, 2],
            ['Rejected', 'cash_on_arrival', 'unpaid', 0, 10, 2],
            ['Cancelled', 'deposit_transfer', 'deposit_paid', null, 28, 4],
        ];
        foreach ($defs as $i => [$status, $method, $payStatus, $paid, $inDays, $nights]) {
            $room = $rooms[$i] ?? $rooms->first();
            if (!$room) return;
            $total = round((float) $room->price * $nights, 2);
            $deposit = round($total * 0.30, 2);
            $amountPaid = $paid ?? ($payStatus === 'paid' ? $total : $deposit);
            $in = now()->addDays($inDays)->toDateString();
            $booking = Booking::updateOrCreate(
                ['email' => 'demo-booking-' . ($i + 1) . '@example.test'],
                ['room_id' => $room->id, 'user_id' => $customer->id, 'adults' => 2, 'children' => $i % 2,
                 'check_in_date' => $in, 'check_out_date' => now()->addDays($inDays + $nights)->toDateString(),
                 'status' => $status, 'total_price' => $total, 'nights' => $nights,
                 'payment_method' => $method, 'payment_status' => $payStatus,
                 'amount_paid' => $amountPaid, 'deposit_amount' => $deposit]);
            // Χωρίς booking translation: πίνακας έχει title, model name (παλιό mismatch),
            // οι κρατήσεις της εφαρμογής δημιουργούνται χωρίς μετάφραση.
        }
    }

    /** 5 παραγγελίες, διάφορες καταστάσεις, με snapshot γραμμές. */
    private function orders(User $customer): void
    {
        $products = Product::where('active', 1)->with('company')->orderBy('id')->take(5)->get();
        $defs = [
            ['Pending', 'cash_on_delivery', 'unpaid', 'pickup', 0],
            ['Confirmed', 'deposit_transfer', 'deposit_paid', 'shipping', 5],
            ['Shipped', 'bank_transfer', 'paid', 'shipping', 5],
            ['ReadyForPickup', 'cash_on_delivery', 'unpaid', 'pickup', 0],
            ['Completed', 'cash_on_delivery', 'paid', 'pickup', 0],
        ];
        foreach ($defs as $i => [$status, $method, $payStatus, $delivery, $shipping]) {
            $product = $products[$i] ?? $products->first();
            if (!$product || !$product->company) return;
            $qty = $i + 1;
            $subtotal = round((float) $product->price * $qty, 2);
            $tax = round($subtotal * 0.24, 2);
            $total = round($subtotal + $tax + $shipping, 2);
            $deposit = round($total * 0.30, 2);
            $paid = $payStatus === 'paid' ? $total : ($payStatus === 'deposit_paid' ? $deposit : 0);
            $order = Order::updateOrCreate(
                ['billing_email' => 'demo-order-' . ($i + 1) . '@example.test'],
                ['user_id' => $customer->id, 'company_id' => $product->company_id, 'status' => $status,
                 'payment_method' => $method, 'payment_status' => $payStatus, 'amount_paid' => $paid,
                 'deposit_amount' => $deposit, 'delivery_method' => $delivery, 'shipping_cost' => $shipping,
                 'billing_name' => 'Σοφία Νικολαΐδου', 'billing_address' => 'Κεντρική οδός 1',
                 'billing_city' => 'Νέα Καρβάλη', 'billing_postalcode' => '64006',
                 'billing_phone' => '6900000000', 'billing_subtotal' => $subtotal,
                 'billing_tax' => $tax, 'billing_total' => $total,
                 'billing_other_info' => 'Demo παραγγελία ' . ($i + 1)]);
            $order->products()->syncWithoutDetaching([$product->id => [
                'quantity' => $qty, 'price' => $product->price,
                'title' => $product->translate('el')->title ?? $product->title, 'sku' => $product->sku]]);
        }
    }

    /** Συνδρομές owners σε διάφορα πακέτα/καταστάσεις + 5 πληρωμές. */
    private function membershipsAndPayments(array $users): void
    {
        $plan = fn (string $slug) => Plan::whereTranslation('slug', $slug, 'en')->first() ?: Plan::first();
        // [user key, plan slug, status, start offset days, end offset days, period, auto-renew]
        $defs = [
            ['company', 'main', 'active', -10, 20, 'monthly', true],
            ['accommodation', 'medium', 'active', -25, 5, 'monthly', false], // λήγει σε 5 ημέρες
            ['venue', 'free', 'expired', -60, -30, 'monthly', false],
            ['group', 'big', 'active', -100, 265, 'yearly', true],
            ['blogger', 'main', 'pending', 0, 30, 'monthly', false],
        ];
        $payDefs = [
            ['paid', 'bank_transfer', -10], ['paid', 'cash', -25], ['pending', 'bank_transfer', -1],
            ['paid', 'deposit_transfer', -100], ['failed', 'bank_transfer', -2],
        ];
        foreach ($defs as $i => [$key, $slug, $status, $startOff, $endOff, $period, $auto]) {
            $p = $plan($slug);
            if (!$p) continue;
            $price = $period === 'yearly' ? (float) ($p->yearly_price ?? $p->price) : (float) $p->price;
            // Μία συνδρομή ανά demo χρήστη (όχι δεύτερη σειρά από ensureMembership).
            $membership = Membership::updateOrCreate(
                ['user_id' => $users[$key]->id],
                ['plan_id' => $p->id, 'status' => $status, 'start_date' => now()->addDays($startOff)->toDateString(),
                 'end_date' => now()->addDays($endOff)->toDateString(), 'billing_period' => $period,
                 'price_snapshot' => $price, 'auto_renew' => $auto,
                 'cancelled_at' => $status === 'cancelled' ? now() : null]);
            [$payStatus, $method, $payOff] = $payDefs[$i];
            Payment::updateOrCreate(
                ['invoice_number' => 'DEMO-INV-' . ($i + 1)],
                ['user_id' => $users[$key]->id, 'membership_id' => $membership->id,
                 'amount' => $price, 'payment_date' => now()->addDays($payOff),
                 'method' => $method, 'status' => $payStatus,
                 'notes' => 'Demo πληρωμή συνδρομής ' . ($i + 1)]);
        }
    }
}
