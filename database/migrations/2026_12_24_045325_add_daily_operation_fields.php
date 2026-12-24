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
        Schema::table('products', function (Blueprint $table) {
            $table->date('sold_out_on')->nullable();
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->json('pickup_hours')->nullable();
            $table->json('closed_dates')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('taken_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('taken_by');
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['pickup_hours', 'closed_dates']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('sold_out_on');
        });
    }
};
