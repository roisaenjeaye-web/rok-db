<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Rank = tingkat kepentingan/severity terpusat.
| weight makin besar = makin kritis (dipakai untuk sorting & gate notifikasi).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_ranks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();      // info|low|medium|high|critical
            $table->string('label', 48);
            $table->unsignedTinyInteger('weight')->default(10);
            $table->string('color', 16)->default('gray'); // gray|blue|amber|orange|red
            $table->boolean('notify')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('weight');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_ranks');
    }
};
