<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Insiden operasional. Dedupe memakai fingerprint + status open:
| unique(fingerprint, open_key) dengan open_key='1' saat open, NULL saat resolved.
| (NULL tidak ikut unique di MySQL/TiDB -> riwayat resolved tetap tersimpan.)
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('fingerprint', 120);           // disk:/var, container:web2-rois-os
            $table->unsignedBigInteger('rank_id')->nullable()->index();
            $table->unsignedBigInteger('node_id')->nullable()->index();
            $table->unsignedBigInteger('entity_id')->nullable()->index();

            $table->string('severity', 24)->default('medium');
            $table->string('kind', 32)->default('generic'); // disk_high, container_down, cron_failed
            $table->string('title', 180);
            $table->text('detail')->nullable();

            $table->string('status', 12)->default('open');   // open|ack|resolved
            $table->string('open_key', 8)->nullable();       // '1' saat open/ack, NULL saat resolved
            $table->unsignedInteger('occurrences')->default(1);

            $table->timestamp('opened_at')->index();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('acked_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->string('acked_by', 96)->nullable();
            $table->string('resolved_by', 96)->nullable();
            $table->text('resolution_note')->nullable();

            $table->timestamp('notified_at')->nullable();
            $table->unsignedTinyInteger('notify_count')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['fingerprint', 'open_key'], 'sys_incidents_open_unique');
            $table->index(['status', 'opened_at']);
            $table->index(['severity', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_incidents');
    }
};
