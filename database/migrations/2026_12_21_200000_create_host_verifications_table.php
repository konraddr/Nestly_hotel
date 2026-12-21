<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wnioski o weryfikację gospodarza (T85).
 * Osoba prywatna albo firma (NIP), akceptuje wyłącznie Super Admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('host_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                 // private | company
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
            $table->string('full_name');
            $table->string('phone', 30);
            $table->string('street');
            $table->string('postal_code', 6);
            $table->string('city');
            $table->string('company_name')->nullable();
            $table->string('nip', 10)->nullable();
            $table->string('regon', 14)->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('host_verifications');
    }
};
