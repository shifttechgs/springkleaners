<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Each booking keeps the service rates it was made at, so raising prices in Admin > Services only affects new
 * bookings. Existing bookings are locked at today's prices, which is what they were quoted at: run this BEFORE
 * changing any service price.
 */
return new class extends Migration
{
    private const FIELDS = ['base_price', 'included_bedrooms', 'included_bathrooms', 'bedroom_price', 'bathroom_price', 'extra_room_price', 'service_fee'];

    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->json('price_rates')->nullable()->after('service_snapshot');
        });

        $rates = DB::table('services')->get()->keyBy('slug')->map(fn ($service) => json_encode(
            collect(self::FIELDS)->mapWithKeys(fn ($field) => [
                $field => str_starts_with($field, 'included_') ? (int) $service->{$field} : (float) $service->{$field},
            ])->all()
        ));

        foreach ($rates as $slug => $json) {
            DB::table('bookings')->where('service', $slug)->whereNull('price_rates')->update(['price_rates' => $json]);
        }
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('price_rates'));
    }
};
