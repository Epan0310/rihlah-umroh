<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('package_itineraries', function (Blueprint $table) {
            $table->json('guidance')->nullable()->after('translations');
        });

        Schema::create('package_itinerary_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_itinerary_id')
                ->constrained('package_itineraries')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(1);
            // flight, transit, hotel, ziarah, tour, ibadah, transfer
            $table->string('stop_type', 30)->default('tour')->index();
            // Moda dari titik sebelumnya ke titik ini: plane, train, bus, car, walk (null utk titik pertama)
            $table->string('transport_mode', 20)->nullable();
            $table->string('airport_code', 10)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('country', 80)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('time_label', 40)->nullable();
            $table->string('duration_label', 60)->nullable();
            $table->string('image_path', 255)->nullable();
            // {"id":{"title":"...","description":"...","tip":"..."}, "en":{...}, "ar":{...}}
            $table->json('translations');
            $table->timestamps();

            $table->index(['package_itinerary_id', 'sort_order'], 'pkg_itin_stops_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_itinerary_stops');

        Schema::table('package_itineraries', function (Blueprint $table) {
            $table->dropColumn('guidance');
        });
    }
};