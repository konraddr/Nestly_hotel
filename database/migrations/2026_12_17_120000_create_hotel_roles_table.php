<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// T66 – Role i uprawnienia (Piotr): rola to zapisany zestaw uprawnień właściciela.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 64);
            $table->string('description', 255)->nullable();
            $table->string('color', 16)->default('blue');
            $table->json('permissions');
            $table->timestamps();

            $table->unique(['owner_id', 'name']);
        });

        Schema::table('workers', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->constrained('hotel_roles')->nullOnDelete();
            $table->string('title', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn('title');
        });

        Schema::dropIfExists('hotel_roles');
    }
};
