<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * E-food πεδία προϊόντος/καταστήματος (Admin + Owner ίδιες φόρμες).
 * Μόνο additive στήλες, nullable/default ασφαλή για παλιά δεδομένα.
 * Καμία παλιά στήλη δεν διαγράφεται (delivery/creditcard/days μένουν).
 */
class AddEfoodAdminFields extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'menu_sort_order')) {
                $table->integer('menu_sort_order')->default(0);
            }
            if (!Schema::hasColumn('products', 'preparation_minutes')) {
                $table->unsignedInteger('preparation_minutes')->nullable();
            }
            if (!Schema::hasColumn('products', 'unit_type')) {
                $table->string('unit_type', 20)->default('piece');
            }
            if (!Schema::hasColumn('products', 'weight_or_volume')) {
                $table->decimal('weight_or_volume', 10, 3)->nullable();
            }
            if (!Schema::hasColumn('products', 'vat_rate')) {
                $table->decimal('vat_rate', 5, 2)->default(24);
            }
            if (!Schema::hasColumn('products', 'discount_price')) {
                $table->decimal('discount_price', 10, 2)->nullable();
            }
            if (!Schema::hasColumn('products', 'discount_start')) {
                $table->dateTime('discount_start')->nullable();
            }
            if (!Schema::hasColumn('products', 'discount_end')) {
                $table->dateTime('discount_end')->nullable();
            }
            if (!Schema::hasColumn('products', 'allergens')) {
                $table->text('allergens')->nullable();
            }
            if (!Schema::hasColumn('products', 'calories')) {
                $table->unsignedInteger('calories')->nullable();
            }
        });

        Schema::table('product_translations', function (Blueprint $table) {
            if (!Schema::hasColumn('product_translations', 'ingredients')) {
                $table->longText('ingredients')->nullable();
            }
        });

        Schema::table('companies', function (Blueprint $table) {
            $columns = [
                'menu_template' => fn () => $table->string('menu_template', 30)->nullable(),
                'address' => fn () => $table->string('address')->nullable(),
                'area' => fn () => $table->string('area')->nullable(),
                'postcode' => fn () => $table->string('postcode', 20)->nullable(),
                'latitude' => fn () => $table->decimal('latitude', 10, 7)->nullable(),
                'longitude' => fn () => $table->decimal('longitude', 10, 7)->nullable(),
                'opening_hours' => fn () => $table->text('opening_hours')->nullable(),
                'closed_days' => fn () => $table->text('closed_days')->nullable(),
                'holiday_mode' => fn () => $table->boolean('holiday_mode')->default(0),
                'delivery_enabled' => fn () => $table->boolean('delivery_enabled')->default(1),
                'pickup_enabled' => fn () => $table->boolean('pickup_enabled')->default(1),
                'delivery_fee' => fn () => $table->decimal('delivery_fee', 10, 2)->nullable(),
                'free_delivery_threshold' => fn () => $table->decimal('free_delivery_threshold', 10, 2)->nullable(),
                'preparation_minutes' => fn () => $table->unsignedInteger('preparation_minutes')->nullable(),
                'iban' => fn () => $table->string('iban', 34)->nullable(),
                'beneficiary' => fn () => $table->string('beneficiary')->nullable(),
                'bank_name' => fn () => $table->string('bank_name')->nullable(),
                'payment_cash' => fn () => $table->boolean('payment_cash')->default(1),
                'payment_card' => fn () => $table->boolean('payment_card')->default(0),
                'payment_pos' => fn () => $table->boolean('payment_pos')->default(0),
                'payment_bank_transfer' => fn () => $table->boolean('payment_bank_transfer')->default(1),
            ];
            foreach ($columns as $name => $add) {
                if (!Schema::hasColumn('companies', $name)) {
                    $add();
                }
            }
        });
        // Παλιά δεδομένα: delivery Yes/No και creditcard κείμενο γίνονται
        // ρητά πεδία, χωρίς διαγραφή των παλιών στηλών.
        if (Schema::hasColumn('companies', 'delivery')) {
            DB::table('companies')->where('delivery', 'No')->update(['delivery_enabled' => 0]);
            DB::table('companies')->where('delivery', 'Yes')->update(['delivery_enabled' => 1]);
        }
        if (Schema::hasColumn('companies', 'creditcard')) {
            DB::table('companies')->whereNotNull('creditcard')->where('creditcard', 'like', '%card%')->update(['payment_card' => 1]);
            DB::table('companies')->whereNotNull('creditcard')->where('creditcard', 'like', '%pos%')->update(['payment_pos' => 1]);
        }
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'menu_sort_order', 'preparation_minutes', 'unit_type',
                'weight_or_volume', 'vat_rate', 'discount_price',
                'discount_start', 'discount_end', 'allergens', 'calories',
            ]);
        });
        Schema::table('product_translations', function (Blueprint $table) {
            $table->dropColumn('ingredients');
        });
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'menu_template', 'address', 'area', 'postcode', 'latitude',
                'longitude', 'opening_hours', 'closed_days', 'holiday_mode',
                'delivery_enabled', 'pickup_enabled', 'delivery_fee',
                'free_delivery_threshold', 'preparation_minutes', 'iban',
                'beneficiary', 'bank_name', 'payment_cash', 'payment_card',
                'payment_pos', 'payment_bank_transfer',
            ]);
        });
    }
}
