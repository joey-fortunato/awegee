<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        } else {
            $this->resumeUsersTable();
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        // MySQL can leave the sessions table behind if a separate index statement fails.
        if (! Schema::hasIndex('sessions', ['user_id'])) {
            Schema::table('sessions', fn (Blueprint $table) => $table->index('user_id'));
        }
        if (! Schema::hasIndex('sessions', ['last_activity'])) {
            Schema::table('sessions', fn (Blueprint $table) => $table->index('last_activity'));
        }
    }

    private function resumeUsersTable(): void
    {
        if (! Schema::hasColumns('users', [
            'id', 'name', 'email', 'email_verified_at', 'password', 'remember_token', 'created_at', 'updated_at',
        ]) || ! Schema::hasIndex('users', ['id'], 'primary')) {
            throw new RuntimeException('A tabela users existente não corresponde à migração inicial da AWEGEE.');
        }

        // MySQL commits DDL separately. Repair the table left by a failed initial run.
        $connection = Schema::getConnection();
        if (in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $tables = array_column(Schema::getTables(), 'engine', 'name');
            $engine = $tables[$connection->getTablePrefix().'users'] ?? '';
            if (strcasecmp($engine, 'InnoDB') !== 0) {
                $users = $connection->getSchemaGrammar()->wrapTable('users');
                $connection->statement("ALTER TABLE {$users} ENGINE=InnoDB");
            }
        }

        if (! Schema::hasIndex('users', ['email'], 'unique')) {
            Schema::table('users', fn (Blueprint $table) => $table->unique('email'));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
