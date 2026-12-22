<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('graduation_documents')) {
            Schema::create('graduation_documents', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('graduation_decision_id')
                    ->unique()
                    ->constrained('graduation_decisions')
                    ->cascadeOnDelete();
                $table->foreignId('school_year_id')
                    ->constrained('school_years')
                    ->cascadeOnDelete();
                $table->foreignId('student_id')
                    ->constrained('students')
                    ->cascadeOnDelete();
                $table->string('skl_number', 100)->nullable()->unique();
                $table->timestamp('skl_issued_at')->nullable();
                $table->foreignId('skl_issued_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('skl_verification_token', 64)->nullable()->unique();
                $table->decimal('final_exam_average', 5, 2)->nullable();
                $table->json('transcript_snapshot')->nullable();
                $table->string('ijazah_serial_number', 100)->nullable()->unique();
                $table->date('ijazah_received_at')->nullable();
                $table->string('thumbprint_status', 24)->default('pending')->index();
                $table->timestamp('thumbprint_at')->nullable();
                $table->foreignId('thumbprint_recorded_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->json('clearance_snapshot')->nullable();
                $table->string('handover_status', 24)->default('stored')->index();
                $table->timestamp('handed_over_at')->nullable();
                $table->string('handed_over_to', 150)->nullable();
                $table->string('handed_over_relation', 60)->nullable();
                $table->foreignId('handed_over_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->foreignId('handover_override_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->text('handover_override_reason')->nullable();
                $table->text('handover_notes')->nullable();
                $table->timestamps();

                $table->index(['school_year_id', 'handover_status'], 'grad_docs_year_handover_idx');
                $table->index(['student_id', 'school_year_id'], 'grad_docs_student_year_idx');
            });
        }

        if (! Schema::hasTable('document_legalization_requests')) {
            Schema::create('document_legalization_requests', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('graduation_document_id')
                    ->constrained('graduation_documents')
                    ->cascadeOnDelete();
                $table->foreignId('student_id')
                    ->constrained('students')
                    ->cascadeOnDelete();
                $table->string('document_type', 24)->index();
                $table->unsignedTinyInteger('copies_count')->default(1);
                $table->string('purpose', 255);
                $table->string('status', 24)->default('submitted')->index();
                $table->foreignId('requested_by')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->foreignId('handled_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamp('ready_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->text('rejected_reason')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['student_id', 'status'], 'doc_legal_student_status_idx');
                $table->index(['graduation_document_id', 'status'], 'doc_legal_doc_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_legalization_requests');
        Schema::dropIfExists('graduation_documents');
    }
};
