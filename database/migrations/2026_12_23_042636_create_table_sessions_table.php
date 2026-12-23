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
        Schema::create('table_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dining_table_id')->constrained();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 4);
            /* True while open and null once closed, so the unique index allows one open session per table. */
            $table->boolean('is_open')->nullable()->default(true);
            $table->timestamp('closed_at')->nullable();
            $table->unique(['dining_table_id', 'is_open']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_sessions');
    }
};
