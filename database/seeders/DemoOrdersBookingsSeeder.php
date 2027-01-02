<?php

namespace Database\Seeders;

use App\Enums\Status;
use App\Models\Accommodation;
use App\Models\AccommodationType;
use App\Models\Booking;
use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Membership;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\RoomPricing;
use App\Services\ShopTotals;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Demo δραστηριότητα για dashboards: παραγγελίες, κρατήσεις και βασικές
 * συνδρομές, χωρίς να ξαναφτιάχνει όλο το RealisticDemoSeeder.
 *
 * Ασφαλές/idempotent:
 * - δεν κάνει truncate/delete σε πραγματικά δεδομένα·
 * - σταθερά demo emails/slugs, ξανατρέξιμο ενημερώνει τις ίδιες εγγραφές·
 * - υπάρχοντες χρήστες δεν αλλάζουν κωδικό·
 * - δεν αγγίζει απόθεμα προϊόντων·
 * - επαναχρησιμοποιεί ενεργά καταστήματα/καταλύματα και φτιάχνει ελάχιστα
 *   demo listings μόνο αν λείπουν.
 *
 * Τρέξιμο: php artisan db:seed --class=DemoOrdersBookingsSeeder
 */
class DemoOrdersBookingsSeeder extends Seeder
{
    private array $summary = [
        'users_created' => 0,
        'memberships_created' => 0,
        'companies_created' => 0,
        'products_created' => 0,
        'accommodations_created' => 0,
        'rooms_created' => 0,
        'orders_created' => 0,
        'orders_updated' => 0,
        'bookings_created' => 0,
        'bookings_updated' => 0,
    ];

    public function run(): void
    {
        $this->call(PlanSeeder::class);

        $users = $this->users();
        $this->memberships($users);

        $companies = $this->companies($users['company']);
        $accommodations = $this->accommodations($users['accommodation']);

        $productIds = $this->orders($users, $companies);
        $roomIds = $this->bookings($users, $accommodations);

        $this->command?->info(sprintf(
            'Demo παραγγελίες/κρατήσεις έτοιμες: %d παραγγελίες (%d νέες, %d ενημερωμένες), '
            . '%d κρατήσεις (%d νέες, %d ενημερωμένες), %d πελάτες, '
            . '%d καταστήματα, %d προϊόντα σε γραμμές, %d καταλύματα, %d δωμάτια.',
            $this->summary['orders_created'] + $this->summary['orders_updated'],
            $this->summary['orders_created'],
            $this->summary['orders_updated'],
            $this->summary['bookings_created'] + $this->summary['bookings_updated'],
            $this->summary['bookings_created'],
            $this->summary['bookings_updated'],
            2,
            $companies->count(),
            count($productIds),
            $accommodations->count(),
            count($roomIds)
        ));
        $this->command?->info(sprintf(
            'Νέα μόνο αν έλειπαν: %d χρήστες, %d συνδρομές, %d καταστήματα, %d προϊόντα, '
            . '%d καταλύματα, %d δωμάτια. Απόθεμα προϊόντων δεν άλλαξε.',
            $this->summary['users_created'],
            $this->summary['memberships_created'],
            $this->summary['companies_created'],
            $this->summary['products_created'],
            $this->summary['accommodations_created'],
            $this->summary['rooms_created']
        ));
    }

    /** @return array<string,User> */
    private function users(): array
    {
        $password = env('SEED_ADMIN_PASSWORD') ?: Str::random(16);
        $created = false;
        $users = [];

        foreach ([
            'customer' => ['customer', 'Customer', 'Σοφία Νικολαΐδου'],
            'customer2' => ['demoCustomer2', 'Customer', 'Δημήτρης Παπαδόπουλος'],
            'company' => ['companyManager', 'Company/Products Owner', 'Γιώργος Καραγιάννης'],
            'accommodation' => ['accommodationManager', 'Accommodation/Rooms Owner', 'Ελένη Δημητρίου'],
        ] as $key => [$username, $roleName, $fullname]) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $email = $username . '@example.test';
            $user = User::where('username', $username)->first()
                ?: User::where('email', $email)->first();

            if (!$user) {
                $user = new User();
                $user->forceFill([
                    'username' => $username,
                    'fullname' => $fullname,
                    'email' => $email,
                    'tel' => '2510316000',
                    'mobile' => '6900000000',
                    'active' => 1,
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                ])->save();
                $created = true;
                $this->summary['users_created']++;
            }

            // Μόνο προσθήκη ρόλου· ποτέ αλλαγή κωδικού/στοιχείων υπάρχοντος χρήστη.
            $user->roles()->syncWithoutDetaching([$role->id]);
            $users[$key] = $user->fresh();
        }

        if ($created && !env('SEED_ADMIN_PASSWORD')) {
            $this->command?->warn(
                'Demo χρηστών κωδικός (μία φορά, μόνο για χρήστες που δημιουργήθηκαν τώρα): ' . $password
            );
        }

        return $users;
    }

    /** Ενεργή συνδρομή για owner dashboards, χωρίς overwrite παλιάς εγγραφής. */
    private function memberships(array $users): void
    {
        $plan = Plan::whereTranslation('slug', 'free', 'en')->first() ?: Plan::first();
        if (!$plan) {
            return;
        }

        foreach ($users as $user) {
            $hasActive = Membership::where('user_id', $user->id)
                ->whereRaw('LOWER(status) = ?', ['active'])
                ->whereDate('end_date', '>=', now()->toDateString())
                ->exists();
            if ($hasActive) {
                continue;
            }

            Membership::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'start_date' => now()->subMonth()->toDateString(),
                'end_date' => now()->addYear()->toDateString(),
                'billing_period' => 'monthly',
                'price_snapshot' => (float) ($plan->price ?? 0),
                'auto_renew' => false,
            ]);
            $this->summary['memberships_created']++;
        }
    }

    /**
     * Τρία ενεργά καταστήματα με ενεργά προϊόντα. Προτίμηση σε καταστήματα
     * του companyManager ώστε να βλέπει εισερχόμενες παραγγελίες.
     */
    private function companies(User $owner): Collection
    {
        $companies = Company::where('active', 1)
            ->whereHas('products', fn ($q) => $q->where('active', 1)->where('price', '>', 0))
            ->with(['products' => fn ($q) => $q->where('active', 1)
                ->where('price', '>', 0)->with('translations')->orderBy('id')])
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Company $company) => [
                $company->user_id === $owner->id ? 0 : 1,
                $company->products->count() >= 2 ? 0 : 1,
                $company->id,
            ])
            ->values();

        $selected = $companies->take(3)->values();

        // Αν κανένα επιλεγμένο δεν ανήκει στον demo owner, πρόσθεσε/επαναχρησιμοποίησε
        // ένα δικό του demo κατάστημα στη θέση του τρίτου.
        if ($selected->count() === 3 && !$selected->contains('user_id', $owner->id)) {
            $selected = $selected->take(2)->push($this->demoCompany($owner, 1))->values();
        }

        while ($selected->count() < 3) {
            $selected->push($this->demoCompany($owner, $selected->count() + 1));
        }

        return $selected->take(3)->values();
    }

    private function demoCompany(User $owner, int $number): Company
    {
        $slug = 'demo-activity-shop-' . $number;
        $company = Company::whereTranslation('slug', $slug)->first();

        if (!$company) {
            $company = new Company();
            $company->forceFill($this->existingColumns('companies', [
                'user_id' => $owner->id,
                'company_type' => $this->typeId(CompanyType::class, 'demo-activity-company-type', 'Κατάστημα'),
                'delivery' => 'Yes',
                'active' => 1,
                'orders_open' => 1,
                'delivery_enabled' => 1,
                'pickup_enabled' => 1,
                'delivery_fee' => 3.50,
                'minimum_order' => 0,
                'preparation_minutes' => 30,
                'payment_cash' => 1,
                'payment_bank_transfer' => 1,
                'telephone' => '2510316020',
                'email' => $slug . '@example.test',
                'address' => 'Κεντρική οδός ' . $number,
                'area' => 'Νέα Καρβάλη',
                'postcode' => '64006',
            ]));
            $this->greekTranslation($company, $slug, 'Demo κατάστημα ' . $number, 'Demo κατάστημα για παραγγελίες.');
            $company->save();
            $this->summary['companies_created']++;
        }

        $this->demoProducts($owner, $company, $number);

        return $company->fresh(['products' => fn ($q) => $q->where('active', 1)
            ->where('price', '>', 0)->with('translations')->orderBy('id')]);
    }

    private function demoProducts(User $owner, Company $company, int $shopNumber): void
    {
        $defs = [
            ['Ψωμί χωριάτικο demo', 3.20],
            ['Ελαιόλαδο demo 1 λίτρο', 9.50],
            ['Μέλι demo 500γρ', 7.80],
        ];

        foreach ($defs as $i => [$title, $price]) {
            $slug = 'demo-activity-product-' . $shopNumber . '-' . ($i + 1);
            if (Product::whereTranslation('slug', $slug)->exists()) {
                continue;
            }

            $product = new Product();
            $product->forceFill($this->existingColumns('products', [
                'user_id' => $owner->id,
                'company_id' => $company->id,
                'product_type' => $this->typeId(ProductType::class, 'demo-activity-product-type', 'Τοπικά προϊόντα'),
                'sku' => 'DEMO-ACT-' . $shopNumber . '-' . ($i + 1),
                'price' => $price,
                'stock' => 25,
                'active' => 1,
                'sold_out' => 0,
                'vat_rate' => (float) config('shop.vat_percent', 24),
                'preparation_minutes' => 15,
            ]));
            $this->greekTranslation($product, $slug, $title, 'Demo προϊόν για παραγγελίες.');
            $product->save();
            $this->summary['products_created']++;
        }
    }

    /**
     * Τρία ενεργά καταλύματα με ενεργό δωμάτιο. Προτίμηση σε καταλύματα του
     * accommodationManager ώστε να βλέπει εισερχόμενες κρατήσεις.
     */
    private function accommodations(User $owner): Collection
    {
        $accommodations = Accommodation::where('active', 1)
            ->whereHas('rooms', fn ($q) => $q->where('active', 1)->where('price', '>', 0))
            ->with(['rooms' => fn ($q) => $q->where('active', 1)
                ->where('price', '>', 0)->with(['translations', 'extras.translations'])->orderBy('id')])
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Accommodation $accommodation) => [
                $accommodation->user_id === $owner->id ? 0 : 1,
                $accommodation->id,
            ])
            ->values();

        $selected = $accommodations->take(3)->values();

        if ($selected->count() === 3 && !$selected->contains('user_id', $owner->id)) {
            $selected = $selected->take(2)->push($this->demoAccommodation($owner, 1))->values();
        }

        while ($selected->count() < 3) {
            $selected->push($this->demoAccommodation($owner, $selected->count() + 1));
        }

        return $selected->take(3)->values();
    }

    private function demoAccommodation(User $owner, int $number): Accommodation
    {
        $slug = 'demo-activity-stay-' . $number;
        $accommodation = Accommodation::whereTranslation('slug', $slug)->first();

        if (!$accommodation) {
            $accommodation = new Accommodation();
            $accommodation->forceFill($this->existingColumns('accommodations', [
                'user_id' => $owner->id,
                'accommodation_type_id' => $this->typeId(
                    AccommodationType::class,
                    'demo-activity-accommodation-type',
                    'Ξενοδοχείο'
                ),
                'active' => 1,
                'total_rooms' => 1,
                'telephone' => '2510316021',
                'email' => $slug . '@example.test',
            ]));
            $this->greekTranslation(
                $accommodation,
                $slug,
                'Demo κατάλυμα ' . $number,
                'Demo κατάλυμα για κρατήσεις.'
            );
            $accommodation->save();
            $this->summary['accommodations_created']++;
        }

        $roomSlug = 'demo-activity-room-' . $number;
        if (!Room::whereTranslation('slug', $roomSlug)->exists()) {
            $room = new Room();
            $room->forceFill($this->existingColumns('rooms', [
                'accommodation_id' => $accommodation->id,
                'room_type_id' => $this->typeId(RoomType::class, 'demo-activity-room-type', 'Δίκλινο'),
                'active' => 1,
                'price' => 45 + ($number * 10),
                'beds' => 1,
                'adults' => 2,
                'kids' => 2,
                'capacity' => 4,
                'min_nights' => 1,
                'cancellation_free_days' => 7,
                'cancellation_fee_percent' => 20,
            ]));
            // Room δηλώνει manager translatable, αλλά room_translations δεν έχει
            // manager column· το greekTranslation κάνει schema guard.
            $this->greekTranslation($room, $roomSlug, 'Demo δωμάτιο ' . $number, 'Demo δωμάτιο για κρατήσεις.');
            $room->save();
            $this->summary['rooms_created']++;
        }

        return $accommodation->fresh(['rooms' => fn ($q) => $q->where('active', 1)
            ->where('price', '>', 0)->with(['translations', 'extras.translations'])->orderBy('id')]);
    }

    /** @return array<int,int> distinct product ids used in demo order lines */
    private function orders(array $users, Collection $companies): array
    {
        // customer, company index, status, delivery, payment method,
        // payment status, age minutes, prep minutes
        $defs = [
            ['customer', 0, 'Pending', 'pickup', 'cash_on_delivery', 'pay_on_delivery', 20, 25],
            ['customer', 1, 'Pending', 'shipping', 'deposit_transfer', 'awaiting_transfer', 120, 35],
            ['customer2', 2, 'Pending', 'pickup', 'bank_transfer', 'awaiting_transfer', 300, 20],
            ['customer', 0, 'Confirmed', 'shipping', 'deposit_transfer', 'deposit_paid', 1440, 30],
            ['customer', 1, 'Confirmed', 'pickup', 'cash_on_delivery', 'pay_on_delivery', 2880, 25],
            ['customer2', 2, 'Shipped', 'shipping', 'bank_transfer', 'paid', 4320, 30],
            ['customer', 2, 'ReadyForPickup', 'pickup', 'cash_on_delivery', 'pay_on_delivery', 240, 20],
            ['customer', 0, 'Completed', 'pickup', 'cash_on_delivery', 'paid', 10080, 25],
            ['customer2', 1, 'Completed', 'shipping', 'bank_transfer', 'paid', 14400, 35],
            ['customer', 2, 'Rejected', 'pickup', 'bank_transfer', 'awaiting_transfer', 17280, 20],
            ['customer', 1, 'Cancelled', 'shipping', 'deposit_transfer', 'deposit_paid', 20160, 30],
            ['customer2', 0, 'Cancelled', 'pickup', 'cash_on_delivery', 'unpaid', 23040, 20],
        ];

        $usedProductIds = [];

        foreach ($defs as $i => [$customerKey, $companyIndex, $status, $delivery, $method, $payStatus, $ageMinutes, $prep]) {
            $customer = $users[$customerKey];
            $company = $companies[$companyIndex];
            $products = $company->products->values();
            if ($products->isEmpty()) {
                continue;
            }

            $lineCount = min(1 + ($i % 3), $products->count());
            $lines = [];
            for ($j = 0; $j < $lineCount; $j++) {
                $product = $products[($i + $j) % $products->count()];
                $qty = 1 + (($i + $j) % 3);
                $unitPrice = method_exists($product, 'effectivePrice')
                    ? (float) $product->effectivePrice()
                    : (float) $product->price;
                $lines[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'unit_price' => round($unitPrice, 2),
                    'comment' => $j === 0 ? 'Demo σχόλιο γραμμής ' . ($i + 1) : null,
                ];
                $usedProductIds[$product->id] = $product->id;
            }

            $calc = ShopTotals::calculate($lines, $delivery, $method);
            $group = $calc['groups'][$company->id] ?? $calc;
            $total = (float) $group['total'];
            $deposit = (float) $group['deposit'];
            $amountPaid = match ($payStatus) {
                'paid' => $total,
                'deposit_paid' => $deposit,
                default => 0.0,
            };

            $createdAt = now()->subMinutes($ageMinutes);
            $acceptedAt = in_array($status, ['Pending'], true)
                ? null
                : $createdAt->copy()->addMinutes(10);
            $estimatedAt = ($acceptedAt ?: $createdAt)->copy()->addMinutes($prep);

            $key = sprintf('demo-activity-order-%02d@example.test', $i + 1);
            $order = Order::where('billing_email', $key)->first() ?: new Order();
            $wasExisting = $order->exists;
            $order->forceFill($this->existingColumns('orders', [
                'user_id' => $customer->id,
                'company_id' => $company->id,
                'status' => $status,
                'payment_method' => $method,
                'payment_status' => $payStatus,
                'amount_paid' => $amountPaid,
                'deposit_amount' => $deposit,
                'delivery_method' => $delivery,
                'shipping_cost' => (float) $group['shipping'],
                'billing_email' => $key,
                'billing_name' => $customer->fullname ?: $customer->username,
                'billing_address' => 'Κεντρική οδός 1',
                'billing_city' => 'Νέα Καρβάλη',
                'billing_province' => 'Καβάλα',
                'billing_postalcode' => '64006',
                'billing_phone' => $customer->mobile ?: '6900000000',
                'billing_subtotal' => (float) $group['subtotal'],
                'billing_tax' => (float) $group['vat'],
                'billing_total' => $total,
                'billing_other_info' => 'Demo παραγγελία δραστηριότητας ' . ($i + 1),
                'comment' => 'Demo παραγγελία από DemoOrdersBookingsSeeder',
                'prep_minutes' => $prep,
                'accepted_at' => $acceptedAt,
                'estimated_ready_at' => $estimatedAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt->copy()->addMinutes(15),
            ]));
            $order->save();
            $this->countUpsert('orders', $wasExisting, $order->wasChanged());

            // Μόνο οι γραμμές αυτής της demo παραγγελίας συγχρονίζονται.
            // Δεν αγγίζεται απόθεμα.
            $pivot = [];
            foreach ($lines as $line) {
                $product = $line['product'];
                $pivot[$product->id] = [
                    'quantity' => $line['qty'],
                    'price' => $line['unit_price'],
                    'title' => $product->translate('el')?->title ?? $product->title,
                    'sku' => $product->sku,
                    'comment' => $line['comment'],
                ];
            }
            $order->products()->sync($pivot);
        }

        return array_values($usedProductIds);
    }

    /** @return array<int,int> distinct room ids used in demo bookings */
    private function bookings(array $users, Collection $accommodations): array
    {
        // customer, accommodation index, status, payment method, payment status,
        // check-in offset days, nights, adults, children, created offset days
        $defs = [
            ['customer', 0, Status::PENDING, 'cash_on_arrival', 'unpaid', 7, 2, 2, 0, -1],
            ['customer', 1, Status::PENDING, 'deposit_transfer', 'awaiting_transfer', 14, 3, 2, 1, -2],
            ['customer2', 2, Status::PENDING, 'bank_transfer', 'awaiting_transfer', 21, 2, 2, 0, -3],
            ['customer', 0, Status::CONFIRMED, 'deposit_transfer', 'deposit_paid', 30, 3, 2, 1, -5],
            ['customer', 1, Status::CONFIRMED, 'bank_transfer', 'paid', 40, 2, 2, 0, -6],
            ['customer2', 2, Status::CONFIRMED, 'cash_on_arrival', 'unpaid', -1, 3, 2, 1, -10],
            ['customer', 0, Status::CONFIRMED, 'bank_transfer', 'paid', -20, 2, 2, 0, -30],
            ['customer2', 1, Status::CONFIRMED, 'deposit_transfer', 'deposit_paid', -35, 4, 2, 2, -45],
            ['customer', 2, Status::REJECTED, 'cash_on_arrival', 'unpaid', 10, 2, 2, 0, -3],
            ['customer2', 0, Status::REJECTED, 'bank_transfer', 'awaiting_transfer', 50, 2, 2, 0, -4],
            ['customer', 1, Status::CANCELEDBYUSER, 'deposit_transfer', 'deposit_paid', 5, 3, 2, 1, -6],
            ['customer2', 2, Status::CANCELEDBYADMIN, 'bank_transfer', 'paid', 60, 2, 2, 0, -7],
        ];

        $usedRoomIds = [];
        $pricing = app(RoomPricing::class);

        foreach ($defs as $i => [$customerKey, $accIndex, $status, $method, $payStatus, $offset, $nights, $adults, $children, $createdOffset]) {
            $customer = $users[$customerKey];
            $accommodation = $accommodations[$accIndex];
            $room = $accommodation->rooms->first();
            if (!$room) {
                continue;
            }
            $usedRoomIds[$room->id] = $room->id;

            $nights = max($nights, max(1, (int) ($room->min_nights ?? 1)));
            $adults = $this->capGuests($adults, $room->adults, $room->capacity, 1);
            $children = $this->capGuests($children, $room->kids, $room->capacity, 0);
            if ((int) $room->capacity > 0 && $adults + $children > (int) $room->capacity) {
                $children = max(0, (int) $room->capacity - $adults);
            }

            $key = sprintf('demo-activity-booking-%02d@example.test', $i + 1);
            $checkIn = $this->availableCheckIn($room, $key, $status, $offset, $nights);
            $checkOut = $checkIn->copy()->addDays($nights);

            // Έξτρα μόνο αν υπάρχουν ήδη ενεργά στο δωμάτιο· αλλιώς 0.
            $extraIds = [];
            if (in_array($i, [3, 5, 7], true)) {
                $extraIds = $room->extras
                    ->where('active', 1)
                    ->take(2)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            $quote = $pricing->quote(
                $room,
                $checkIn->toDateString(),
                $checkOut->toDateString(),
                $extraIds,
                $method
            );

            $total = (float) $quote['total'];
            $deposit = (float) $quote['deposit_amount'];
            $amountPaid = match ($payStatus) {
                'paid' => $total,
                'deposit_paid' => $deposit,
                default => 0.0,
            };

            $freeDays = (int) $quote['cancellation_free_days'];
            $feePercent = (float) $quote['cancellation_fee_percent'];
            $cancelledAt = null;
            $cancellationFee = null;

            if ($status === Status::CANCELEDBYUSER) {
                // Demo ακύρωση πελάτη με ορατή χρέωση, ακόμη κι αν το δωμάτιο
                // δεν έχει ορισμένη πολιτική.
                if ($feePercent <= 0) {
                    $feePercent = 20.0;
                    $freeDays = 7;
                }
                $cancelledAt = now()->subDay();
                $probe = new Booking();
                $probe->forceFill([
                    'check_in_date' => $checkIn->toDateString(),
                    'total_price' => $total,
                    'cancellation_free_days' => $freeDays,
                    'cancellation_fee_percent' => $feePercent,
                ]);
                $cancellationFee = $pricing->cancellationFee($probe, $cancelledAt);
            } elseif ($status === Status::CANCELEDBYADMIN) {
                $cancelledAt = now()->subDays(2);
                $cancellationFee = 0.0;
            }

            $createdAt = now()->addDays($createdOffset)->setTime(10, 0);
            $booking = Booking::where('email', $key)->first() ?: new Booking();
            $wasExisting = $booking->exists;
            $booking->forceFill($this->existingColumns('bookings', [
                'room_id' => $room->id,
                'user_id' => $customer->id,
                'email' => $key,
                'adults' => $adults,
                'children' => $children,
                'check_in_date' => $checkIn->toDateString(),
                'check_out_date' => $checkOut->toDateString(),
                'status' => $status,
                'nights' => $nights,
                'room_total' => (float) $quote['room_total'],
                'extras_total' => (float) $quote['extras_total'],
                'total_price' => $total,
                'cancellation_free_days' => $freeDays,
                'cancellation_fee_percent' => $feePercent,
                'cancellation_fee' => $cancellationFee,
                'cancelled_at' => $cancelledAt,
                'payment_method' => $method,
                'payment_status' => $payStatus,
                'amount_paid' => $amountPaid,
                'deposit_amount' => $deposit,
                'created_at' => $createdAt,
                'updated_at' => $cancelledAt ?: $createdAt->copy()->addHour(),
            ]));
            $booking->save();
            $this->countUpsert('bookings', $wasExisting, $booking->wasChanged());

            // Snapshot έξτρα μόνο για αυτή τη demo κράτηση.
            $desiredExtraIds = [];
            foreach ($quote['extras'] as $extra) {
                $desiredExtraIds[] = (int) $extra['room_extra_id'];
                $booking->extras()->updateOrCreate(
                    ['room_extra_id' => $extra['room_extra_id']],
                    [
                        'title_el' => $extra['title_el'],
                        'title_en' => $extra['title_en'],
                        'price' => $extra['price'],
                        'charge_type' => $extra['charge_type'],
                        'nights' => $extra['nights'],
                        'total' => $extra['total'],
                    ]
                );
            }
            $booking->extras()
                ->when($desiredExtraIds, fn ($q) => $q->whereNotIn('room_extra_id', $desiredExtraIds))
                ->delete();
        }

        return array_values($usedRoomIds);
    }

    /**
     * Αποφυγή επικάλυψης Pending/Confirmed στο ίδιο δωμάτιο, ακόμη κι αν
     * υπάρχουν ήδη πραγματικές ή RealisticDemo κρατήσεις.
     */
    private function availableCheckIn(Room $room, string $key, string $status, int $offset, int $nights): Carbon
    {
        $base = now()->startOfDay()->addDays($offset);
        if (!in_array($status, [Status::PENDING, Status::CONFIRMED], true)) {
            return $base;
        }

        $shifts = $offset >= 0
            ? [0, 7, 14, 21, 28, 35, 42, 49, 56, 63, 70, 77]
            : [0, -7, -14, -21, -28, -35, -42, 7, 14, 21, 28, 35];

        foreach ($shifts as $shift) {
            $checkIn = $base->copy()->addDays($shift);
            $checkOut = $checkIn->copy()->addDays($nights);
            $overlaps = Booking::where('room_id', $room->id)
                ->where('email', '!=', $key)
                ->whereIn('status', [Status::PENDING, Status::CONFIRMED])
                ->whereDate('check_in_date', '<', $checkOut->toDateString())
                ->whereDate('check_out_date', '>', $checkIn->toDateString())
                ->exists();
            if (!$overlaps) {
                return $checkIn;
            }
        }

        return $base->copy()->addDays(84);
    }

    private function capGuests(int $wanted, $roomLimit, $capacity, int $minimum): int
    {
        $limit = is_numeric($roomLimit) && (int) $roomLimit > 0
            ? (int) $roomLimit
            : ((int) $capacity > 0 ? (int) $capacity : $wanted);

        return max($minimum, min($wanted, $limit));
    }

    private function typeId(string $model, string $slug, string $greekTitle): int
    {
        $type = $model::whereTranslation('slug', $slug)->first() ?: $model::first();
        if ($type) {
            return (int) $type->id;
        }

        $type = new $model();
        $this->greekTranslation($type, $slug, $greekTitle, $greekTitle);
        $type->save();

        return (int) $type->id;
    }

    /**
     * Ελληνική μετάφραση μόνο, με schema guard σε κάθε πεδίο.
     * Ο auto-translate observer γεμίζει en όταν είναι ενεργός.
     */
    private function greekTranslation($model, string $slug, string $title, string $description): void
    {
        $translation = $model->translateOrNew('el');
        $values = [
            'title' => $title,
            'slug' => $slug,
            'meta_description' => $title,
            'meta_keywords' => 'Νέα Καρβάλη',
            'manager' => 'Υπεύθυνος demo',
            'description' => $description,
            'ingredients' => 'Demo συστατικά',
        ];

        foreach ($values as $field => $value) {
            if (Schema::hasColumn($translation->getTable(), $field)) {
                $translation->{$field} = $value;
            }
        }
    }

    /** Κρατά μόνο στήλες που υπάρχουν πραγματικά στον πίνακα. */
    private function existingColumns(string $table, array $values): array
    {
        return array_filter(
            $values,
            fn ($value, $column) => Schema::hasColumn($table, $column),
            ARRAY_FILTER_USE_BOTH
        );
    }

    private function countUpsert(string $kind, bool $wasExisting, bool $wasChanged): void
    {
        if (!$wasExisting) {
            $this->summary[$kind . '_created']++;
        } else {
            // Υπάρχουσα demo εγγραφή: μετρά ως ενημερωμένη/επαναχρησιμοποιημένη,
            // ακόμη κι αν αυτή τη φορά οι τιμές ήταν ήδη ίδιες.
            $this->summary[$kind . '_updated']++;
        }
    }
}
