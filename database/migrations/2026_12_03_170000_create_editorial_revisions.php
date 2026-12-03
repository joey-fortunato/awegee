<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editorial_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('entry_id')->constrained('editorial_entries')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('revision');
            $table->string('event');
            $table->json('payload');
            $table->timestamp('created_at');
            $table->index(['entry_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editorial_revisions');
    }
};
