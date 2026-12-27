<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Node = mesin/host yang dimonitor. Tanpa foreign key (TiDB-friendly).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_nodes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 48)->unique();          // web1, web2, db, edge
            $table->string('name', 96);
            $table->string('hostname', 128)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('role', 32)->default('web');     // web|db|cache|worker|edge
            $table->string('os', 64)->nullable();
            $table->unsignedSmallInteger('cpu_cores')->default(1);
            $table->unsignedInteger('mem_total_mb')->default(0);
            $table->unsignedInteger('disk_total_gb')->default(0);

            /* snapshot terakhir, biar dashboard tak perlu agregasi tabel besar */
            $table->float('disk_used_percent')->default(0);
            $table->float('mem_used_percent')->default(0);
            $table->float('cpu_used_percent')->default(0);
            $table->float('load_1m')->default(0);
            $table->unsignedInteger('containers_running')->default(0);
            $table->unsignedInteger('containers_total')->default(0);

            $table->string('status', 16)->default('unknown'); // up|degraded|down|unknown
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_nodes');
    }
};
