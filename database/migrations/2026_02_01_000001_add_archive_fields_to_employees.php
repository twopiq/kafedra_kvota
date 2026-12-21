<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            $t->boolean('is_active')->default(true)->after('notes');
            $t->boolean('is_public')->default(true)->after('is_active');
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            $t->dropSoftDeletes();
            $t->dropColumn(['is_active', 'is_public']);
        });
    }
};
