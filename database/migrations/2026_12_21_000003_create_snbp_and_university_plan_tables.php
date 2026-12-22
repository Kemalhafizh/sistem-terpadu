<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('snbp_eligibility_batches', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_year_id')->unique()->constrained('school_years')->cascadeOnDelete();
            $table->string('accreditation_grade', 5)->default('A');
            $table->unsignedTinyInteger('quota_percent')->default(40);
            $table->unsignedInteger('total_grade12_students')->default(0);
            $table->unsignedInteger('eligible_quota_count')->default(0);
            $table->string('status', 32)->default('draft');
            $table->foreignId('workflow_request_id')->nullable()->constrained('workflow_requests')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('snbp_eligibility_rankings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('batch_id')->constrained('snbp_eligibility_batches')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->unsignedInteger('rank_position');
            $table->unsignedTinyInteger('semesters_count')->default(0);
            $table->json('semester_averages')->nullable();
            $table->decimal('overall_average', 6, 3)->nullable();
            $table->decimal('supporting_average', 6, 3)->nullable();
            $table->unsignedSmallInteger('verified_achievement_count')->default(0);
            $table->boolean('is_complete_semesters')->default(false);
            $table->string('eligibility_status', 32)->default('reserve');
            $table->text('opt_out_reason')->nullable();
            $table->foreignId('opt_out_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opt_out_at')->nullable();
            $table->timestamp('promoted_from_reserve_at')->nullable();
            $table->timestamp('pdss_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['batch_id', 'student_id'], 'snbp_rankings_batch_student_unique');
            $table->index(['batch_id', 'rank_position']);
            $table->index(['batch_id', 'eligibility_status']);
        });

        Schema::create('student_university_plans', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_year_id')->constrained('school_years')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('pathway', 32)->default('snbp');
            $table->string('first_choice_university', 180);
            $table->string('first_choice_major', 180);
            $table->string('second_choice_university', 180)->nullable();
            $table->string('second_choice_major', 180)->nullable();
            $table->decimal('latest_tryout_score', 6, 2)->nullable();
            $table->string('admission_status', 32)->default('planning');
            $table->string('accepted_university', 180)->nullable();
            $table->string('accepted_major', 180)->nullable();
            $table->text('counselor_notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_year_id', 'student_id'], 'student_univ_plans_year_student_unique');
            $table->index(['school_year_id', 'pathway']);
            $table->index(['school_year_id', 'admission_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_university_plans');
        Schema::dropIfExists('snbp_eligibility_rankings');
        Schema::dropIfExists('snbp_eligibility_batches');
    }
};
