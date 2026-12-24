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
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('split_of')->nullable()->constrained('payments');
            $table->decimal('cash_received', 12, 2)->nullable();
        });

        Schema::table('table_calls', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable();
            $table->decimal('cash_amount', 12, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('table_calls', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'cash_amount']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('split_of');
            $table->dropColumn('cash_received');
        });
    }
};
