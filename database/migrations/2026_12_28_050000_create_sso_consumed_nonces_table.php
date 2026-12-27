<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('sso_consumed_nonces')) {
            Schema::create('sso_consumed_nonces', function (Blueprint $table) {
                $table->id();
                $table->char('jti', 36)->unique();
                $table->timestamp('consumed_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sso_consumed_nonces');
    }
};
