<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Страховка на случай дублей, созданных до появления индекса:
        // оставляем самую раннюю запись на (пользователь, день, тип).
        DB::statement('
            DELETE d1 FROM daily_entertainments d1
            INNER JOIN daily_entertainments d2
              ON d1.user_id = d2.user_id AND d1.date = d2.date AND d1.type = d2.type AND d1.id > d2.id
        ');

        Schema::table('daily_entertainments', function (Blueprint $table) {
            // «Одна карта в день» теперь гарантирует сама база, а не только код.
            $table->unique(['user_id', 'date', 'type'], 'daily_ent_user_date_type_unique');
        });
    }

    public function down(): void
    {
        Schema::table('daily_entertainments', function (Blueprint $table) {
            $table->dropUnique('daily_ent_user_date_type_unique');
        });
    }
};
