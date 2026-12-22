<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('city', 80);
            $table->string('country', 80)->default('Saudi Arabia');
            $table->string('category', 40)->default('haramain')->index(); // haramain, historical, retreat
            $table->string('image_path', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('destination_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name', 140);
            $table->string('tagline', 200)->nullable();
            $table->text('description')->nullable();
            $table->text('visitor_tip')->nullable();
            $table->timestamps();

            $table->unique(['destination_id', 'locale'], 'dest_trans_locale_uq');
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('tier', 40)->default('signature')->index(); // signature, private, executive, seasonal
            $table->unsignedSmallInteger('duration_days');
            $table->unsignedBigInteger('starting_price'); // IDR tanpa desimal
            $table->string('currency', 3)->default('IDR');
            $table->string('cover_image', 255)->nullable();
            $table->json('gallery_images')->nullable();
            $table->string('hotel_makkah', 140)->nullable();
            $table->string('hotel_madinah', 140)->nullable();
            $table->unsignedTinyInteger('hotel_rating')->nullable();
            $table->string('airline', 100)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('draft')->index(); // draft, published, archived
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('package_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name', 150);
            $table->string('subtitle', 220)->nullable();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->json('highlights')->nullable();
            $table->json('inclusions')->nullable();
            $table->json('exclusions')->nullable();
            $table->timestamps();

            $table->unique(['package_id', 'locale'], 'pkg_trans_locale_uq');
        });

        Schema::create('package_departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->string('departure_code', 50)->unique();
            $table->date('departure_date')->index();
            $table->date('return_date');
            $table->unsignedSmallInteger('quota_total')->default(20);
            $table->unsignedSmallInteger('quota_reserved')->default(0);
            $table->unsignedSmallInteger('quota_sold')->default(0);
            $table->unsignedBigInteger('price_quad');
            $table->unsignedBigInteger('price_triple')->nullable();
            $table->unsignedBigInteger('price_double')->nullable();
            $table->string('status', 20)->default('open')->index(); // open, limited, full, closed, departed
            $table->timestamps();
        });

        Schema::create('package_itineraries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number');
            $table->string('city', 80)->nullable();
            $table->json('translations'); // {"id":{"title":"...","body":"..."}, "en":..., "ar":...}
            $table->timestamps();

            $table->unique(['package_id', 'day_number'], 'pkg_itinerary_day_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_itineraries');
        Schema::dropIfExists('package_departures');
        Schema::dropIfExists('package_translations');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('destination_translations');
        Schema::dropIfExists('destinations');
    }
};