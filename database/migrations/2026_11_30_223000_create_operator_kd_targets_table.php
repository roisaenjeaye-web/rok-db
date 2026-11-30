<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('operator_kd_targets')) {
            return;
        }

        Schema::create('operator_kd_targets', function (Blueprint $table) {
            $table->id();
            $table->string('worker_name', 120)->index();
            $table->integer('kd_number')->index();
            $table->integer('daily_target')->default(0);
            $table->timestamps();

            $table->unique(['worker_name', 'kd_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operator_kd_targets');
    }
};
