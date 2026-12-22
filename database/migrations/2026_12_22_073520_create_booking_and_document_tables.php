<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 40)->unique();
            $table->string('full_name', 140);
            $table->string('email')->nullable();
            $table->string('phone', 30);
            $table->string('preferred_locale', 5)->default('id');
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->string('preferred_month', 30)->nullable();
            $table->unsignedSmallInteger('pax_count')->default(1);
            $table->string('room_preference', 20)->nullable();
            $table->json('preferences')->nullable();
            $table->text('notes')->nullable();
            $table->string('source', 40)->default('landing_page');
            $table->string('status', 30)->default('new')->index(); // new, contacted, qualified, proposal_sent, converted, lost
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('package_id')->constrained('packages')->restrictOnDelete();
            $table->foreignId('package_departure_id')->constrained('package_departures')->restrictOnDelete();
            $table->string('room_type', 20); // quad, triple, double
            $table->unsignedSmallInteger('pax_count');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('total_amount');
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->string('currency', 3)->default('IDR');
            $table->string('status', 30)->default('pending_payment')->index();
            $table->text('special_requests')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_pilgrims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('full_name', 140);
            $table->string('gender', 10)->nullable(); // male, female
            $table->date('birth_date')->nullable();
            $table->string('nationality', 60)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('nik')->nullable(); // disimpan terenkripsi lewat Eloquent cast
            $table->text('passport_number')->nullable(); // disimpan terenkripsi lewat Eloquent cast
            $table->date('passport_expiry_date')->nullable();
            $table->string('relationship', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('dp'); // dp, installment, settlement, addon
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('IDR');
            $table->string('status', 20)->default('unpaid')->index(); // unpaid, pending, paid, expired, void, refunded
            $table->string('payment_method', 50)->nullable();
            $table->string('payment_gateway', 50)->nullable();
            $table->string('gateway_reference', 120)->nullable();
            $table->text('payment_url')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 50);
            $table->string('event_id', 120);
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->json('payload');
            $table->boolean('signature_valid')->default(false);
            $table->string('status', 20)->default('received')->index(); // received, processed, ignored, failed
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['provider', 'event_id'], 'pay_webhook_provider_event_uq');
        });

        Schema::create('booking_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_pilgrim_id')->nullable()->constrained('booking_pilgrims')->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_type', 40)->index(); // ktp, passport, kk, vaccine_meningitis, photo, visa, flight_ticket, other
            $table->string('original_name', 255);
            $table->string('disk', 30)->default('local'); // private storage, bukan public
            $table->string('storage_path', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->string('checksum_sha256', 64)->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending, verified, rejected
            $table->text('rejection_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_documents');
        Schema::dropIfExists('payment_webhooks');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('booking_pilgrims');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('leads');
    }
};