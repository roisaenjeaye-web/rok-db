<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('activity_logs')) {
            return;
        }

        try {
            Schema::table('activity_logs', function (Blueprint $table) {
                $table->index(['action', 'created_at'], 'idx_logs_action_created');
            });
        } catch (\Throwable $e) {
            // Index already exists
        }

        try {
            Schema::table('activity_logs', function (Blueprint $table) {
                $table->index(['kd_number', 'created_at'], 'idx_logs_kd_created');
            });
        } catch (\Throwable $e) {
            // Index already exists
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('activity_logs')) {
            return;
        }

        try {
            Schema::table('activity_logs', function (Blueprint $table) {
                $table->dropIndex('idx_logs_action_created');
            });
        } catch (\Throwable $e) {
            // Ignore
        }

        try {
            Schema::table('activity_logs', function (Blueprint $table) {
                $table->dropIndex('idx_logs_kd_created');
            });
        } catch (\Throwable $e) {
            // Ignore
        }
    }
};
