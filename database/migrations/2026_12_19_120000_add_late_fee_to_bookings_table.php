<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('late_fee', 10, 2)->default(0)->after('total_price');
            $table->unsignedTinyInteger('payment_reminders')->default(0)->after('late_fee');
            $table->timestamp('last_reminded_at')->nullable()->after('payment_reminders');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['late_fee', 'payment_reminders', 'last_reminded_at']);
        });
    }
};
