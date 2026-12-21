<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('number')->unique();
            $t->string('name');
            $t->string('color', 20)->default('#2563eb');
            $t->string('image')->nullable();
            $t->decimal('quota_professor', 8, 2)->default(0);
            $t->decimal('quota_dotsent', 8, 2)->default(0);
            $t->decimal('quota_katta', 8, 2)->default(0);
            $t->decimal('quota_assistent', 8, 2)->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
