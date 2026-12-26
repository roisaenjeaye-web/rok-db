<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'queue_status')) {
                    $table->string('queue_status', 24)->default('queued')->index()->after('status');
                }
                if (! Schema::hasColumn('orders', 'queue_priority')) {
                    $table->unsignedSmallInteger('queue_priority')->default(100)->index()->after('queue_status');
                }
                if (! Schema::hasColumn('orders', 'allocated_by')) {
                    $table->string('allocated_by', 64)->nullable()->after('queue_priority');
                }
                if (! Schema::hasColumn('orders', 'allocated_at')) {
                    $table->timestamp('allocated_at')->nullable()->after('allocated_by');
                }
                if (! Schema::hasColumn('orders', 'stock_check_note')) {
                    $table->string('stock_check_note', 255)->nullable()->after('allocated_at');
                }
            });

            DB::table('orders')->where('status', 'completed')->update(['queue_status' => 'completed']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                foreach (['queue_status', 'queue_priority', 'allocated_by', 'allocated_at', 'stock_check_note'] as $col) {
                    if (Schema::hasColumn('orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
