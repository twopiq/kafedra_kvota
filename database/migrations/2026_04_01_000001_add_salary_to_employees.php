<?php

use App\Support\Pay;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            $t->unsignedBigInteger('salary')->nullable()->after('degree'); // oylik, so'm
        });

        // Eski erkin matnli darajani jadval darajasiga o'tkazish va oylikni hisoblash
        DB::table('employees')->orderBy('id')->each(function ($e) {
            $tier = Pay::normalize($e->position, $e->degree);
            DB::table('employees')->where('id', $e->id)->update([
                'degree' => $tier,
                'salary' => Pay::salary($e->position, $tier, (float) $e->rate),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('salary'));
    }
};
