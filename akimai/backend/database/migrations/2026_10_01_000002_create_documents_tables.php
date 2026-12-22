<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_counters', function (Blueprint $t) {
            $t->string('direction', 16);
            $t->unsignedSmallInteger('year');
            $t->unsignedBigInteger('value')->default(0);
            $t->primary(['direction', 'year']);
        });

        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->string('number', 40)->nullable()->unique();
            $t->string('direction', 16);                       // incoming | outgoing | internal
            $t->string('doc_type', 40)->nullable();
            $t->string('subject', 500)->nullable();
            $t->string('sender', 300)->nullable();
            $t->string('recipient', 300)->nullable();
            $t->date('doc_date')->nullable();
            $t->date('deadline')->nullable();
            $t->string('status', 32)->default('draft');
            $t->unsignedSmallInteger('confidentiality')->default(1);
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->string('topic', 120)->nullable();
            $t->string('priority', 16)->nullable();
            $t->string('language', 8)->nullable();
            $t->text('ocr_text')->nullable();
            $t->string('ocr_status', 16)->default('pending');  // pending | done | failed
            $t->string('ocr_checksum', 64)->nullable();
            $t->jsonb('extracted')->nullable();                // сырой результат ML (реквизиты + классификация)
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('registered_at')->nullable();
            $t->timestamps();

            $t->index(['department_id', 'status']);
            $t->index(['direction', 'id']);
            $t->index('doc_date');
            $t->index(['status', 'id']);
            $t->index('created_by');
            $t->index('created_at');
        });

        // Полнотекстовый вектор поддерживается самой БД (generated column) — приложение его не трогает.
        DB::statement("
            ALTER TABLE documents ADD COLUMN search_vector tsvector GENERATED ALWAYS AS (
                setweight(to_tsvector('russian', coalesce(subject, '')), 'A') ||
                setweight(to_tsvector('russian', coalesce(number, '') || ' ' || coalesce(sender, '')), 'B') ||
                setweight(to_tsvector('russian', coalesce(ocr_text, '')), 'C')
            ) STORED
        ");
        DB::statement('CREATE INDEX documents_search_idx ON documents USING gin (search_vector)');
        DB::statement('CREATE INDEX documents_subject_trgm ON documents USING gin (subject gin_trgm_ops)');
        DB::statement('CREATE INDEX documents_number_trgm ON documents USING gin (number gin_trgm_ops)');

        Schema::create('document_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version')->default(1);
            $t->string('path', 500);
            $t->string('original_name', 300);
            $t->string('mime_type', 120)->nullable();
            $t->unsignedBigInteger('size')->default(0);
            $t->string('checksum', 64);
            $t->foreignId('uploaded_by')->constrained('users');
            $t->timestamps();

            $t->unique(['document_id', 'version']);
        });

        // Фрагменты текста + эмбеддинги для смыслового поиска (pgvector, 384 измерения)
        DB::statement('
            CREATE TABLE document_chunks (
                id bigserial PRIMARY KEY,
                document_id bigint NOT NULL REFERENCES documents(id) ON DELETE CASCADE,
                chunk_index integer NOT NULL,
                content text NOT NULL,
                embedding vector(384) NOT NULL,
                model varchar(60) NOT NULL,
                UNIQUE (document_id, chunk_index)
            )
        ');
        DB::statement('CREATE INDEX document_chunks_embedding_idx ON document_chunks USING hnsw (embedding vector_cosine_ops)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS document_chunks');
        Schema::dropIfExists('document_files');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('document_counters');
    }
};
