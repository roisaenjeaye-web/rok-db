<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kingdoms', function (Blueprint $table) {
            if (!Schema::hasColumn('kingdoms', 'daily_target')) {
                $table->integer('daily_target')->nullable()->after('cooldown_hours');
            }
            if (!Schema::hasColumn('kingdoms', 'weekly_target')) {
                $table->integer('weekly_target')->nullable()->after('daily_target');
            }
            if (!Schema::hasColumn('kingdoms', 'monthly_target')) {
                $table->integer('monthly_target')->nullable()->after('weekly_target');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kingdoms', function (Blueprint $table) {
            foreach (['daily_target', 'weekly_target', 'monthly_target'] as $col) {
                if (Schema::hasColumn('kingdoms', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
