<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Результаты «развлечений» по дням: tarot | dice (на пользователя).
        Schema::create('daily_entertainments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('type', 16); // tarot | dice
            $table->json('payload');
            $table->timestamps();

            // Таро: ровно одна карта в день. Для кубика ограничения нет — см. dice_rolls.
            $table->index(['user_id', 'date', 'type']);
        });

        Schema::create('dice_rolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('value');
            $table->timestamps();

            $table->index(['user_id', 'date']);
        });

        // Тексты, сгенерированные ИИ: гороскоп и «установка дня».
        // Общие для всех пользователей с одним знаком — экономим токены.
        Schema::create('ai_texts', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 16);        // horoscope | setting
            $table->string('sign', 16);        // aries ... pisces
            $table->date('date');
            $table->string('status', 16)->default('pending'); // pending | ready | failed
            $table->text('content')->nullable();
            $table->string('error', 255)->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamps();

            $table->unique(['kind', 'sign', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_texts');
        Schema::dropIfExists('dice_rolls');
        Schema::dropIfExists('daily_entertainments');
    }
};
