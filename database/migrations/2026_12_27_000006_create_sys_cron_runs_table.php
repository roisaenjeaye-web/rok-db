<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Riwayat eksekusi cron/script. Output dipotong 2000 char agar storage hemat.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_cron_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('node_id')->nullable()->index();
            $table->string('job', 96);                    // general-push, backup-db, sitemap
            $table->string('status', 16)->default('ok');  // ok|failed|running|skipped
            $table->unsignedSmallInteger('exit_code')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('started_at')->index();
            $table->timestamp('finished_at')->nullable();
            $table->string('output', 2000)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['job', 'started_at']);
            $table->index(['status', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_cron_runs');
    }
};
