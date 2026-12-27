<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Jejak perintah (CLI rois-hub, API, Telegram). Tanpa argumen sensitif:
| service menyaring --password/--token sebelum menyimpan.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_command_audits', function (Blueprint $table) {
            $table->id();
            $table->string('actor', 96)->default('system');
            $table->string('channel', 24)->default('cli');  // cli|api|telegram|whatsapp|cron
            $table->string('command', 160);
            $table->text('args')->nullable();
            $table->smallInteger('exit_code')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('ip', 45)->nullable();
            $table->string('output_excerpt', 1000)->nullable();
            $table->timestamp('executed_at')->index();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['channel', 'executed_at']);
            $table->index(['command', 'executed_at']);
            $table->index('actor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_command_audits');
    }
};
