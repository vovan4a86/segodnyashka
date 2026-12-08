<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interests', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('title', 128);
            $table->string('emoji', 16)->nullable();
            // Ключевые слова для подбора новостей (JSON-массив строк).
            $table->json('keywords');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('interest_profile', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('interest_id')->constrained()->cascadeOnDelete();
            $table->decimal('weight', 4, 2)->default(1.00);
            $table->timestamps();

            $table->unique(['profile_id', 'interest_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interest_profile');
        Schema::dropIfExists('interests');
    }
};
