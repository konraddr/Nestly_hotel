<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('brand');
            $table->char('last4', 4);
            $table->unsignedTinyInteger('exp_month');
            $table->unsignedSmallInteger('exp_year');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('payout_iban')->nullable()->after('phone');
            $table->char('payout_iban_last4', 4)->nullable()->after('payout_iban');
            $table->string('payout_schedule')->nullable()->after('payout_iban_last4');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['payout_iban', 'payout_iban_last4', 'payout_schedule']);
        });
    }
};
