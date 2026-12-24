<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Every table the staff of a branch works with, so each query filters by one indexed column. */
    private const TABLES = ['dining_tables', 'table_sessions', 'table_calls', 'takeaways', 'orders', 'online_checkouts', 'cash_registers', 'payments'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $firstBranchId = DB::table('branches')->min('id');

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('branch_id')->nullable()->constrained();
            });

            DB::table($name)->update(['branch_id' => $firstBranchId]);

            Schema::table($name, function (Blueprint $table) {
                $table->unsignedBigInteger('branch_id')->nullable(false)->change();
            });
        }

        // Numbers and the open register repeat from one branch to another.
        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dropUnique(['number']);
            $table->unique(['branch_id', 'number']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['business_date', 'number']);
            $table->unique(['branch_id', 'business_date', 'number']);
            $table->index(['branch_id', 'status']);
        });

        Schema::table('cash_registers', function (Blueprint $table) {
            $table->dropUnique(['is_open']);
            $table->unique(['branch_id', 'is_open']);
            $table->index(['branch_id', 'closed_at']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['branch_id', 'business_date']);
        });

        Schema::table('table_calls', function (Blueprint $table) {
            $table->index(['branch_id', 'attended_at']);
        });
    }

    /**
     * Reverse the migrations. It fails when two branches repeat a number, because they
     * no longer fit in a single restaurant.
     */
    public function down(): void
    {
        Schema::table('dining_tables', function (Blueprint $table) {
            $table->unique('number');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unique(['business_date', 'number']);
        });

        Schema::table('cash_registers', function (Blueprint $table) {
            $table->unique('is_open');
        });

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropForeign(['branch_id']);
            });
        }

        Schema::table('dining_tables', fn (Blueprint $table) => $table->dropUnique(['branch_id', 'number']));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['branch_id', 'business_date', 'number']);
            $table->dropIndex(['branch_id', 'status']);
        });
        Schema::table('cash_registers', function (Blueprint $table) {
            $table->dropUnique(['branch_id', 'is_open']);
            $table->dropIndex(['branch_id', 'closed_at']);
        });
        Schema::table('payments', fn (Blueprint $table) => $table->dropIndex(['branch_id', 'business_date']));
        Schema::table('table_calls', fn (Blueprint $table) => $table->dropIndex(['branch_id', 'attended_at']));

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('branch_id');
            });
        }
    }
};
