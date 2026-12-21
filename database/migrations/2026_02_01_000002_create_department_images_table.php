<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rasm bazada saqlanadi: bepul hostda fayl tizimi vaqtinchalik.
        Schema::create('department_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('mime', 40);
            $t->longText('data'); // base64
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_images');
    }
};
