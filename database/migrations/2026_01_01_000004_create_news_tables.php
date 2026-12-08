<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->char('url_hash', 40)->unique();
            $table->string('title', 500);
            $table->string('source', 128);
            $table->string('url', 2048);
            $table->text('summary')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });

        Schema::create('news_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('news_article_id')->constrained()->cascadeOnDelete();
            $table->string('reaction', 16); // interesting | not_interesting
            $table->timestamps();

            $table->unique(['user_id', 'news_article_id']);
        });

        Schema::create('adaptation_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);   // topic | source | keyword
            $table->string('key', 191);
            $table->decimal('weight', 5, 3)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'kind', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adaptation_weights');
        Schema::dropIfExists('news_feedback');
        Schema::dropIfExists('news_articles');
    }
};
