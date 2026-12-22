<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->foreignId('assignee_id')->constrained('users');
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->text('instructions')->nullable();
            $t->date('due_date');
            $t->unsignedTinyInteger('priority')->default(1);   // 0 низкий, 1 обычный, 2 высокий, 3 срочный
            $t->string('status', 16)->default('assigned');
            $t->text('result_text')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('reminded_at')->nullable();
            $t->decimal('risk_score', 5, 4)->nullable();       // вероятность просрочки (ML)
            $t->jsonb('risk_factors')->nullable();
            $t->timestamps();

            $t->index(['assignee_id', 'status']);
            $t->index(['department_id', 'status']);
            $t->index('document_id');
            $t->index(['status', 'completed_at']);
        });
        // Частичный индекс только по активным поручениям — именно их ищут планировщик и дашборд
        DB::statement("CREATE INDEX assignments_open_due_idx ON assignments (due_date) WHERE status IN ('new','assigned','in_progress','overdue')");

        Schema::create('assignment_participants', function (Blueprint $t) {
            $t->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['assignment_id', 'user_id']);
            $t->index('user_id');
        });

        Schema::create('assignment_comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->text('body');
            $t->timestamps();
            $t->index(['assignment_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_comments');
        Schema::dropIfExists('assignment_participants');
        Schema::dropIfExists('assignments');
    }
};
