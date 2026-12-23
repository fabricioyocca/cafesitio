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
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('table_guest_id')->nullable()->change();
            $table->unsignedInteger('number')->nullable()->change();
            $table->foreignId('takeaway_id')->nullable()->constrained();
            $table->string('takeaway_mode', 20)->nullable();
            $table->timestamp('pickup_at')->nullable();
            $table->timestamp('kitchen_at')->nullable();
            $table->string('cancel_reason', 200)->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('table_session_id')->nullable()->change();
            $table->foreignId('takeaway_id')->nullable()->constrained();
        });

        Schema::table('online_checkouts', function (Blueprint $table) {
            $table->foreignId('table_session_id')->nullable()->change();
            $table->foreignId('table_guest_id')->nullable()->change();
            $table->foreignId('takeaway_id')->nullable()->constrained();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The original columns stay nullable: takeaway rows would not fit otherwise.
        Schema::table('online_checkouts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('takeaway_id');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('takeaway_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('takeaway_id');
            $table->dropColumn(['takeaway_mode', 'pickup_at', 'kitchen_at', 'cancel_reason']);
        });
    }
};
