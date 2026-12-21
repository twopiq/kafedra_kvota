<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->constrained()->cascadeOnDelete();
            $t->string('full_name');
            $t->string('position', 30);
            $t->string('employment', 20)->default('asosiy');
            $t->decimal('rate', 4, 2)->default(1);
            $t->string('degree')->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('email')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['department_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
