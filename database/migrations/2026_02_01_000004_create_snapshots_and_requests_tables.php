<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quota_snapshots', function (Blueprint $t) {
            $t->id();
            $t->string('label', 100);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->json('data');
            $t->timestamps();
        });

        Schema::create('quota_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->json('payload');
            $t->string('reason', 500);
            $t->string('status', 12)->default('pending')->index();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('decision_note', 500)->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quota_requests');
        Schema::dropIfExists('quota_snapshots');
    }
};
