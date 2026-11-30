<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('activity_logs')) {
            return;
        }

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('actor_name', 120)->index();
            $table->string('actor_role', 30)->default('Operator')->index();
            $table->string('credited_worker', 120)->nullable()->index();
            $table->string('category', 50)->index();
            $table->string('action', 80)->index();
            $table->integer('kd_number')->nullable()->index();
            $table->string('target', 255)->nullable();
            $table->text('summary');
            $table->json('details')->nullable();
            $table->string('anomaly_flag', 100)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
