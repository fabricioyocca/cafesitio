<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('takeaways', function (Blueprint $table) {
            $table->id();
            $table->string('token', 40)->unique();
            $table->string('name', 40)->nullable();
            $table->string('phone', 20)->nullable()->index();
            $table->json('cart')->nullable();
            $table->timestamp('placed_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('takeaway_mode', 20)->default('prepaid');
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->boolean('accepts_takeaway')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('accepts_takeaway');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('takeaway_mode');
        });

        Schema::dropIfExists('takeaways');
    }
};
