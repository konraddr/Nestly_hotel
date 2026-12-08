<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            $table->string('property_type', 20)->default('hotel')->after('name');
            $table->boolean('instant_booking')->default(true);
            $table->string('cancellation_policy', 20)->default('elastyczne');
            $table->boolean('self_check_in')->default(false);
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->unsignedTinyInteger('bedrooms')->nullable()->after('capacity');
            $table->unsignedTinyInteger('bathrooms')->nullable()->after('bedrooms');
        });
    }

    public function down(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            $table->dropColumn(['property_type', 'instant_booking', 'cancellation_policy', 'self_check_in']);
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn(['bedrooms', 'bathrooms']);
        });
    }
};
