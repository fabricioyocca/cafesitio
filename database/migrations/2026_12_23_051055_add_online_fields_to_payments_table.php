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
            $table->foreignId('online_checkout_id')->nullable()->constrained();
            $table->string('external_id', 40)->nullable()->unique();
            $table->string('review_note', 200)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('online_checkout_id');
            $table->dropUnique(['external_id']);
            $table->dropColumn(['external_id', 'review_note']);
        });
    }
};
