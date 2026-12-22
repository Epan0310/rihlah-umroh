<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('spiritual_contents', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('category', 30)->index(); // miqat, tawaf, sai, tahallul, dua, guide
            $table->unsignedSmallInteger('step_order')->default(0);
            $table->longText('arabic_text')->nullable();
            $table->text('transliteration')->nullable();
            $table->string('source_reference', 200)->nullable();
            $table->string('audio_path', 255)->nullable();
            $table->string('status', 20)->default('draft')->index(); // draft, in_review, approved, published, archived
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('spiritual_content_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spiritual_content_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title', 160);
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->text('meaning')->nullable();
            $table->timestamps();

            $table->unique(['spiritual_content_id', 'locale'], 'sp_content_trans_locale_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spiritual_content_translations');
        Schema::dropIfExists('spiritual_contents');
    }
};