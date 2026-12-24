<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The role a person had becomes a permanent one in the first branch.
     */
    public function up(): void
    {
        Schema::create('branch_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            // Days of the week it applies to, from 1 (Monday) to 7. Null means every day.
            $table->json('weekdays')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });

        $branchId = DB::table('branches')->min('id');

        if ($branchId) {
            DB::table('users')->where('is_admin', false)->whereNotNull('role')->orderBy('id')->get()->each(
                fn (object $user) => DB::table('branch_assignments')->insert([
                    'branch_id' => $branchId,
                    'user_id' => $user->id,
                    'role' => $user->role,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]),
            );
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->nullable();
        });

        DB::table('branch_assignments')->whereIn('role', ['kitchen', 'waiter', 'cashier'])->orderByDesc('id')->get()->each(
            fn (object $assignment) => DB::table('users')->where('id', $assignment->user_id)->update(['role' => $assignment->role]),
        );

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::dropIfExists('branch_assignments');
    }
};
