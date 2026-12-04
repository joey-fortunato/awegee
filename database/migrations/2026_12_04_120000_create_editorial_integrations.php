<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editorial_integrations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('secret_hash', 64)->unique();
            $table->boolean('may_publish')->default(false);
            $table->timestamp('expires_at');
            $table->timestamps();
        });
        Schema::table('editorial_revisions', function (Blueprint $table) {
            $table->uuid('integration_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('editorial_revisions', fn (Blueprint $table) => $table->dropColumn('integration_id'));
        Schema::dropIfExists('editorial_integrations');
    }
};
