<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Time-series ringan: 1 baris per (node, metric, detik).
| Unique index mencegah duplikat saat script push di-retry -> hemat storage.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_metric_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('node_id')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('metric', 48);              // disk.root.percent, mem.used.percent
            $table->double('value')->default(0);
            $table->string('unit', 12)->default('');   // %, MB, ms, count
            $table->timestamp('captured_at')->index();

            $table->unique(['node_id', 'metric', 'captured_at'], 'sys_metric_unique');
            $table->index(['entity_id', 'captured_at']);
            $table->index(['metric', 'captured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_metric_snapshots');
    }
};
