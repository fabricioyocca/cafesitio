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
        Schema::create('online_checkouts', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->foreignId('table_session_id')->constrained();
            $table->foreignId('table_guest_id')->constrained();
            $table->json('order_ids');
            $table->decimal('amount', 10, 2);
            $table->decimal('tip', 10, 2)->default(0);
            $table->string('preference_id')->nullable();
            $table->text('payment_url')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('online_checkouts');
    }
};
