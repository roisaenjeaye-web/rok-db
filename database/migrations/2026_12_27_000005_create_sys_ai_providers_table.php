<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Status & pemakaian provider AI (9router, dsb). Tidak menyimpan prompt/response.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 48)->unique();       // 9router, openrouter, ollama
            $table->string('name', 96);
            $table->string('driver', 32)->default('http');
            $table->string('model', 96)->nullable();
            $table->string('endpoint', 255)->nullable();

            $table->string('status', 16)->default('unknown'); // ok|degraded|down|unknown
            $table->unsignedInteger('latency_ms')->default(0);
            $table->unsignedInteger('tokens_in')->default(0);
            $table->unsignedInteger('tokens_out')->default(0);
            $table->double('cost_usd')->default(0);
            $table->double('quota_used')->default(0);
            $table->double('quota_limit')->default(0);
            $table->unsignedInteger('error_count')->default(0);

            $table->timestamp('last_used_at')->nullable();
            $table->text('last_error')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_ai_providers');
    }
};
