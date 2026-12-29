<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('status')->default('active');
        });

        Schema::create('colleges', function (Blueprint $table) {
            $table->id();
            $table->text('code')->unique();
            $table->text('name');
            $table->text('status')->default('active');
            $table->timestampsTz();
        });

        Schema::create('college_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->index()->constrained()->restrictOnDelete();
            $table->text('status')->default('active');
            $table->timestampsTz();
            $table->unique(['college_id', 'user_id']);
            $table->unique(['college_id', 'id']);
        });

        foreach (['users', 'colleges', 'college_memberships'] as $table) {
            DB::statement("ALTER TABLE {$table} ADD CHECK (status IN ('active', 'blocked'))");
        }

        Schema::create('college_membership_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained()->restrictOnDelete();
            $table->foreignId('membership_id');
            $table->text('role');
            $table->timestampsTz();
            $table->unique(['college_id', 'id']);
            $table->unique(['college_id', 'membership_id', 'role'], 'membership_role_unique');
            // Обычный FK по membership_id не проверит совпадение колледжей.
            $table->foreign(['college_id', 'membership_id'], 'role_membership_fk')
                ->references(['college_id', 'id'])->on('college_memberships')->restrictOnDelete();
        });
        DB::statement("ALTER TABLE college_membership_roles ADD CHECK (role IN ('student', 'teacher'))");

        Schema::create('domain_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_membership_id');
            $table->text('action');
            $table->text('entity_type');
            $table->bigInteger('entity_id');
            $table->timestampTz('occurred_at')->useCurrent();
            $table->jsonb('safe_summary');
            $table->unique(['college_id', 'id']);
            $table->index(['college_id', 'actor_membership_id']);
            $table->foreign(['college_id', 'actor_membership_id'], 'audit_actor_fk')
                ->references(['college_id', 'id'])->on('college_memberships')->restrictOnDelete();
        });

        // Записи журнала нельзя переписать даже прямым запросом в обход Eloquent.
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION reject_domain_audit_change() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'domain_audit_logs is append-only' USING ERRCODE = '55000';
            END;
            $$;
            CREATE TRIGGER domain_audit_append_only
                BEFORE UPDATE OR DELETE OR TRUNCATE ON domain_audit_logs
                FOR EACH STATEMENT EXECUTE FUNCTION reject_domain_audit_change();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_audit_logs');
        DB::statement('DROP FUNCTION reject_domain_audit_change()');
        Schema::dropIfExists('college_membership_roles');
        Schema::dropIfExists('college_memberships');
        Schema::dropIfExists('colleges');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
