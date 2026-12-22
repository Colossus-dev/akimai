<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Журнал только дописывается (append-only): без updated_at, без обновлений из приложения
        Schema::create('action_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('entity_type', 40);
            $t->string('entity_id', 40)->nullable();
            $t->string('action', 40);
            $t->jsonb('meta')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();

            $t->index(['entity_type', 'entity_id', 'id']);
            $t->index(['user_id', 'id']);
            $t->index(['action', 'id']);
            $t->index('created_at');
        });

        Schema::create('ml_predictions', function (Blueprint $t) {
            $t->id();
            $t->string('task', 30);                              // classification | routing | risk
            $t->string('model_version', 60);
            $t->string('entity_type', 30);
            $t->unsignedBigInteger('entity_id');
            $t->jsonb('prediction');
            $t->decimal('confidence', 5, 4)->nullable();
            $t->jsonb('confirmed_value')->nullable();            // что в итоге выбрал сотрудник
            $t->boolean('is_correct')->nullable();               // совпала ли рекомендация с выбором
            $t->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamps();

            $t->index(['entity_type', 'entity_id', 'task']);
            $t->index(['task', 'confirmed_at']);
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['notifiable_id', 'read_at']);
        });

        Schema::create('meetings', function (Blueprint $t) {
            $t->id();
            $t->date('date');
            $t->string('title', 300);
            $t->jsonb('participants')->default('[]');
            $t->text('transcript')->nullable();
            $t->string('protocol_status', 20)->default('none');  // none | draft | approved
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meetings');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('ml_predictions');
        Schema::dropIfExists('action_logs');
    }
};
