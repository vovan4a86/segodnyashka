<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_texts', function (Blueprint $table) {
            // ai — сгенерировано ИИ; offline — запасной шаблон («офлайн-версия»).
            $table->string('source', 16)->default('ai')->after('status');
            $table->timestamp('started_at')->nullable()->after('attempts');
        });
    }

    public function down(): void
    {
        Schema::table('ai_texts', function (Blueprint $table) {
            $table->dropColumn(['source', 'started_at']);
        });
    }
};
