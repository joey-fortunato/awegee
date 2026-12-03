<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('editorial_role')->nullable();
        });

        Schema::create('editorial_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key');
            $table->string('kind');
            $table->string('language', 2);
            $table->string('route')->unique();
            $table->string('template');
            $table->json('draft');
            $table->json('published')->nullable();
            $table->uuid('draft_revision');
            $table->uuid('published_revision')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['key', 'language']);
            $table->index(['kind', 'language', 'published_at']);
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('email', 254)->unique();
            $table->string('language', 2);
            $table->timestamp('consented_at');
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('editorial_entries');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('editorial_role');
        });
    }
};
