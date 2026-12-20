<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('duty_teacher_schedules')) {
            Schema::create('duty_teacher_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_year_id')->constrained('school_years')->cascadeOnDelete();
                $table->unsignedTinyInteger('day_of_week'); // 1=Senin .. 6=Sabtu
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role_type', 20)->default('anggota'); // koordinator | anggota
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['school_year_id', 'day_of_week', 'user_id'], 'duty_sched_sy_day_user_uniq');
                $table->index(['day_of_week', 'is_active'], 'duty_sched_day_active_idx');
            });
        }

        if (! Schema::hasTable('daily_duty_logs')) {
            Schema::create('daily_duty_logs', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
                $table->string('duty_date', 10)->unique(); // Y-m-d (konsisten dengan class_sessions)
                $table->foreignId('coordinator_id')->constrained('users')->cascadeOnDelete();
                $table->text('summary_notes')->nullable();
                $table->text('incidents_notes')->nullable();
                $table->unsignedInteger('guest_count')->default(0);
                $table->unsignedInteger('empty_class_count')->default(0);
                $table->string('status', 20)->default('draft'); // draft | submitted | reviewed
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();

                $table->index(['status', 'duty_date'], 'daily_duty_logs_status_date_idx');
            });
        }

        if (! Schema::hasTable('teacher_substitutions')) {
            Schema::create('teacher_substitutions', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('duty_date', 10); // Y-m-d
                $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
                $table->foreignId('class_session_id')->nullable()->constrained('class_sessions')->nullOnDelete();
                $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('original_teacher_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('substitute_teacher_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('leave_request_id')->nullable()->constrained('leave_requests')->nullOnDelete();
                $table->string('mode', 30)->default('inval_teacher'); // inval_teacher | independent_task | merged_class
                $table->text('task_instruction')->nullable();
                $table->string('status', 20)->default('assigned'); // pending | assigned | completed | cancelled
                $table->boolean('honor_eligible')->default(true);
                $table->foreignId('assigned_by')->constrained('users')->cascadeOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['schedule_id', 'duty_date'], 'teacher_sub_sched_date_uniq');
                $table->index(['duty_date', 'status'], 'teacher_sub_date_status_idx');
                $table->index(['substitute_teacher_id', 'duty_date'], 'teacher_sub_substitute_date_idx');
            });
        }

        if (! Schema::hasTable('student_gate_passes')) {
            Schema::create('student_gate_passes', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
                $table->string('pass_date', 10); // Y-m-d
                $table->string('pass_type', 30); // izin_keluar | dispensasi_lomba | pulang_sakit_uks | keterlambatan_masuk
                $table->string('reason', 500);
                $table->string('destination', 255)->nullable();
                $table->string('pickup_person_name', 150)->nullable();
                $table->string('pickup_person_relation', 100)->nullable();
                $table->foreignId('uks_visit_id')->nullable()->constrained('uks_visits')->nullOnDelete();
                $table->timestamp('valid_from');
                $table->timestamp('expected_return_at')->nullable();
                $table->timestamp('actual_out_at')->nullable();
                $table->timestamp('actual_return_at')->nullable();
                $table->unsignedInteger('late_minutes')->nullable();
                $table->string('qr_token', 64)->unique();
                $table->string('status', 20)->default('requested'); // requested | approved | checked_out | returned | closed | rejected
                $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('gate_verified_out_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('gate_verified_in_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('discipline_log_id')->nullable()->constrained('student_point_logs')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['pass_date', 'pass_type', 'status'], 'gate_pass_date_type_status_idx');
                $table->index(['student_id', 'pass_date'], 'gate_pass_student_date_idx');
            });
        }

        if (Schema::hasTable('class_sessions')) {
            Schema::table('class_sessions', function (Blueprint $table) {
                if (! Schema::hasColumn('class_sessions', 'substitute_teacher_id')) {
                    $table->foreignId('substitute_teacher_id')
                        ->nullable()
                        ->after('teacher_id')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('class_sessions', 'substitution_mode')) {
                    $table->string('substitution_mode', 30)
                        ->nullable()
                        ->after('substitute_teacher_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('class_sessions')) {
            Schema::table('class_sessions', function (Blueprint $table) {
                if (Schema::hasColumn('class_sessions', 'substitution_mode')) {
                    $table->dropColumn('substitution_mode');
                }
                if (Schema::hasColumn('class_sessions', 'substitute_teacher_id')) {
                    $table->dropConstrainedForeignId('substitute_teacher_id');
                }
            });
        }

        Schema::dropIfExists('student_gate_passes');
        Schema::dropIfExists('teacher_substitutions');
        Schema::dropIfExists('daily_duty_logs');
        Schema::dropIfExists('duty_teacher_schedules');
    }
};
