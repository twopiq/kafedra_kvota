<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->text('value')->nullable();
        });

        Schema::create('backups', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20)->default('excel');      // excel (barcha kafedra va xodimlar)
            $t->string('method', 10)->default('manual');   // manual | auto
            $t->string('status', 10)->default('ok');       // ok | failed
            $t->unsignedBigInteger('size')->default(0);
            $t->string('note', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->longText('data')->nullable();              // base64 .xlsx
            $t->timestamps();
            $t->index('created_at');
        });

        Schema::create('request_stats', function (Blueprint $t) {
            $t->timestamp('hour')->primary();
            $t->unsignedInteger('hits')->default(0);
            $t->unsignedInteger('errors')->default(0);
            $t->unsignedBigInteger('total_ms')->default(0);
            $t->unsignedInteger('max_ms')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_stats');
        Schema::dropIfExists('backups');
        Schema::dropIfExists('settings');
    }
};
