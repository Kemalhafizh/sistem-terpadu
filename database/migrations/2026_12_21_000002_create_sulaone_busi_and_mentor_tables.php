<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('busi_daily_records', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->string('record_date', 10);
            $table->string('activity_type', 32);
            $table->string('surah_name', 100)->nullable();
            $table->string('ayah_range', 60)->nullable();
            $table->unsignedSmallInteger('total_students')->default(0);
            $table->unsignedSmallInteger('present_count')->default(0);
            $table->unsignedSmallInteger('exempt_count')->default(0);
            $table->unsignedSmallInteger('absent_count')->default(0);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['classroom_id', 'record_date', 'activity_type'], 'busi_daily_classroom_date_activity_unique');
            $table->index(['record_date', 'activity_type']);
        });

        Schema::create('busi_student_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('busi_daily_record_id')->constrained('busi_daily_records')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('status', 24);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['busi_daily_record_id', 'student_id'], 'busi_exc_record_student_unique');
            $table->index(['student_id', 'status']);
        });

        Schema::create('morning_charity_collections', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->string('collection_date', 10);
            $table->decimal('amount', 12, 2);
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('charity_campaign_id')->nullable()->constrained('charity_campaigns')->nullOnDelete();
            $table->foreignId('charity_donation_id')->nullable()->constrained('charity_donations')->nullOnDelete();
            $table->string('status', 24)->default('submitted');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('receipt_number', 50)->unique();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['collection_date', 'status']);
            $table->index(['classroom_id', 'collection_date']);
        });

        Schema::create('islamic_graduation_certifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('tahfidz_juz_achieved', 4, 2)->default(0);
            $table->string('btaq_predicate', 24)->nullable();
            $table->string('ibadah_practice_predicate', 24)->nullable();
            $table->string('status', 24)->default('in_progress');
            $table->string('certificate_number', 80)->nullable()->unique();
            $table->string('verification_token', 64)->nullable()->unique();
            $table->foreignId('examiner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['school_year_id', 'student_id'], 'islamic_cert_year_student_unique');
            $table->index(['status']);
        });

        Schema::create('mentor_teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('status', 24)->default('active');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['school_year_id', 'student_id'], 'mentor_assignment_year_student_unique');
            $table->index(['teacher_id', 'status']);
        });

        Schema::create('mentor_mentoring_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('assignment_id')->constrained('mentor_teacher_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->string('session_date', 10);
            $table->string('domain', 32);
            $table->json('habit_scores')->nullable();
            $table->text('summary');
            $table->text('follow_up_action')->nullable();
            $table->boolean('escalated_to_bk')->default(false);
            $table->foreignId('counseling_session_id')->nullable()->constrained('counseling_sessions')->nullOnDelete();
            $table->boolean('visible_to_parent')->default(true);
            $table->timestamps();

            $table->index(['student_id', 'session_date']);
            $table->index(['teacher_id', 'session_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mentor_mentoring_logs');
        Schema::dropIfExists('mentor_teacher_assignments');
        Schema::dropIfExists('islamic_graduation_certifications');
        Schema::dropIfExists('morning_charity_collections');
        Schema::dropIfExists('busi_student_exceptions');
        Schema::dropIfExists('busi_daily_records');
    }
};
