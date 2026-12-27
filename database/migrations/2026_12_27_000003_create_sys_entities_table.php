<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Entity = objek yang dicek: container, service, url, db, job.
| Dipakai untuk fingerprint insiden: <type>:<code>.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_entities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('node_id')->nullable()->index();
            $table->unsignedBigInteger('rank_id')->nullable()->index();
            $table->string('code', 96);                        // web2-rois-os, nginx, db.rois_os
            $table->string('name', 128);
            $table->string('type', 24)->default('container');   // container|service|url|db|job|disk
            $table->string('endpoint', 255)->nullable();
            $table->unsignedInteger('check_interval_s')->default(300);
            $table->string('last_status', 16)->default('unknown'); // up|degraded|down|unknown
            $table->text('last_message')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['type', 'code'], 'sys_entities_type_code_unique');
            $table->index(['node_id', 'type']);
            $table->index(['is_active', 'last_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_entities');
    }
};
