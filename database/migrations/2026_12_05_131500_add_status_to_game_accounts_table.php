<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('game_accounts')) {
            return;
        }

        Schema::table('game_accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('game_accounts', 'status')) {
                $table->string('status', 30)->default('aman')->after('notes')->index();
            }
            if (!Schema::hasColumn('game_accounts', 'status_note')) {
                $table->string('status_note', 255)->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('game_accounts')) {
            return;
        }

        Schema::table('game_accounts', function (Blueprint $table) {
            if (Schema::hasColumn('game_accounts', 'status_note')) {
                $table->dropColumn('status_note');
            }
            if (Schema::hasColumn('game_accounts', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
