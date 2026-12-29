<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('category')->index(); // catatan, musim-cuaca, regulasi, panduan, kesehatan, tips-ibadah
            $table->string('cover_image')->nullable();
            $table->string('author_name')->default('Tim Redaksi Rihlah');
            $table->unsignedSmallInteger('reading_minutes')->default(5);
            $table->json('title');   // ['id' => '...', 'en' => '...', 'ar' => '...']
            $table->json('excerpt'); // ringkasan singkat
            $table->json('content'); // isi HTML terstruktur (<h2>, <p>, <ul>, <table>)
            $table->string('status')->default('draft')->index(); // draft | published
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};