<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. What was a single restaurant becomes the first branch.
     */
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 60)->unique();
            $table->boolean('is_public')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('address', 160)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('map_query', 200)->nullable();
            $table->boolean('accepts_takeaway')->default(true);
            $table->json('pickup_hours')->nullable();
            $table->json('closed_dates')->nullable();
            $table->timestamps();
        });

        $setting = DB::table('site_settings')->first();

        if ($setting || DB::table('dining_tables')->exists()) {
            DB::table('branches')->insert([
                'name' => 'Pje. Diego de Rojas',
                'slug' => 'diego-de-rojas',
                'is_public' => true,
                'address' => $setting?->address,
                'city' => $setting?->city,
                'phone' => $setting?->phone,
                'whatsapp' => $setting?->whatsapp,
                'map_query' => $setting?->map_query,
                'accepts_takeaway' => $setting->accepts_takeaway ?? true,
                'pickup_hours' => $setting?->pickup_hours,
                'closed_dates' => $setting?->closed_dates,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['accepts_takeaway', 'pickup_hours', 'closed_dates']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->boolean('accepts_takeaway')->default(true);
            $table->json('pickup_hours')->nullable();
            $table->json('closed_dates')->nullable();
        });

        $branch = DB::table('branches')->orderBy('id')->first();

        if ($branch) {
            DB::table('site_settings')->update([
                'accepts_takeaway' => $branch->accepts_takeaway,
                'pickup_hours' => $branch->pickup_hours,
                'closed_dates' => $branch->closed_dates,
            ]);
        }

        Schema::dropIfExists('branches');
    }
};
