<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('slug', 50)->unique();
            $t->jsonb('permissions')->default('[]');
            $t->timestamps();
        });

        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name', 200);
            $t->string('slug', 50)->unique();   // совпадает с метками ML-классификатора
            $t->foreignId('parent_id')->nullable()->constrained('departments')->nullOnDelete();
            $t->unsignedBigInteger('manager_id')->nullable();
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('email', 150)->unique();
            $t->string('password');
            $t->string('position', 200)->nullable();
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('role_id')->constrained();
            $t->unsignedSmallInteger('clearance')->default(1);   // допуск: 0 публичный … 3 ДСП
            $t->string('status', 16)->default('active');          // active | blocked
            $t->unsignedSmallInteger('failed_login_count')->default(0);
            $t->timestamp('locked_until')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->timestamps();

            $t->index(['department_id', 'status']);
        });

        Schema::table('departments', function (Blueprint $t) {
            $t->foreign('manager_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('departments', fn (Blueprint $t) => $t->dropForeign(['manager_id']));
        Schema::dropIfExists('users');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('roles');
    }
};
