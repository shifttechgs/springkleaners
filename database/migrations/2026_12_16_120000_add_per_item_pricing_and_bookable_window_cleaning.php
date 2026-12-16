<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Window Cleaning becomes a standalone service clients can book online. It has no base rate or room sizes: the
 * price is the windows and glass door panels booked (the per-item add-ons), with an R500 minimum call-out.
 *
 *  - services.pricing: "rooms" (base rate + bedrooms/bathrooms, as before) or "items" (per-item add-ons only).
 *  - services.minimum_price: the least a booking of this service costs; 0 means no minimum.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('pricing', 20)->default('rooms')->after('unit_label');
            $table->decimal('minimum_price', 10, 2)->default(0)->after('service_fee');
        });

        $values = [
            'name' => 'Window Cleaning',
            'tagline' => 'Streak-free windows and glass doors, inside and out.',
            'description' => 'Interior and exterior glass, frames, sills and tracks, priced per window and per glass door panel.',
            'inclusions' => json_encode([
                'Interior & exterior glass',
                'Frames & sills wiped down',
                'Tracks cleared of sand & grit',
                'Streak-free squeegee finish',
                'Accessible upper-floor windows (extension pole)',
                'Screens cleaned where removable',
            ]),
            'icon' => 'window',
            'pricing' => 'items',
            'base_price' => 0,
            'included_bedrooms' => 0,
            'included_bathrooms' => 0,
            'bedroom_price' => 0,
            'bathroom_price' => 0,
            'extra_room_price' => 0,
            'service_fee' => 0,
            'minimum_price' => 500,
            'avg_hours' => 2,
            'unit_label' => 'visit',
            'bookable' => true,
            'updated_at' => now(),
        ];

        if (DB::table('services')->where('slug', 'window-cleaning')->exists()) {
            DB::table('services')->where('slug', 'window-cleaning')->update($values);
        } else {
            DB::table('services')->insert([
                ...$values,
                'slug' => 'window-cleaning',
                'sort_order' => (int) DB::table('services')->max('sort_order') + 1,
                'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('services')->where('slug', 'window-cleaning')->update([
            'base_price' => 50,
            'unit_label' => 'window',
            'bookable' => false,
            'updated_at' => now(),
        ]);

        Schema::table('services', fn (Blueprint $table) => $table->dropColumn(['pricing', 'minimum_price']));
    }
};
