<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * إدارة طلاب الدفعات (جروبات الأوفلاين/الأونلاين المختلطة): فرق، نقاط التزام، إنذارات، سجل التنبيهات.
 * إضافي بالكامل: جداول جديدة + أعمدة nullable. مفيش تعديل أو حذف لأي حاجة موجودة.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cohort_teams')) {
            Schema::create('cohort_teams', function (Blueprint $table) {
                $table->id();
                $table->foreignId('offline_course_group_id')->constrained('offline_course_groups')->cascadeOnDelete();
                $table->string('name', 120);
                $table->foreignId('leader_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('color', 20)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index('offline_course_group_id');
            });
        }

        if (! Schema::hasTable('cohort_team_members')) {
            Schema::create('cohort_team_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cohort_team_id')->constrained('cohort_teams')->cascadeOnDelete();
                $table->foreignId('offline_course_group_id')->constrained('offline_course_groups')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                // الطالب في فريق واحد بس جوّه الجروب
                $table->unique(['offline_course_group_id', 'user_id'], 'cohort_team_member_unique');
            });
        }

        if (! Schema::hasTable('cohort_discipline_events')) {
            Schema::create('cohort_discipline_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('offline_course_group_id')->constrained('offline_course_groups')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->string('kind', 30); // absent, late, task_missed, task_late, team_excluded, bonus, deduction
                $table->integer('points');
                $table->string('source_type', 40)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->string('note', 500)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('occurred_at')->nullable();
                $table->timestamp('notified_at')->nullable();
                $table->timestamps();
                $table->unique(['student_id', 'kind', 'source_type', 'source_id'], 'cohort_event_source_unique');
                $table->index(['offline_course_group_id', 'student_id'], 'cohort_event_group_student_idx');
            });
        }

        if (! Schema::hasTable('cohort_warnings')) {
            Schema::create('cohort_warnings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('offline_course_group_id')->constrained('offline_course_groups')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->string('level', 20); // notice, warning, at_risk
                $table->string('reason', 500);
                $table->json('metrics')->nullable();
                $table->timestamp('notified_at')->nullable();
                $table->string('whatsapp_status', 40)->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('resolution', 30)->nullable(); // cleared, certificate_hold, contacted
                $table->string('resolution_note', 500)->nullable();
                $table->timestamps();
                $table->unique(['offline_course_group_id', 'student_id', 'level'], 'cohort_warning_level_unique');
            });
        }

        if (! Schema::hasTable('cohort_alerts_sent')) {
            Schema::create('cohort_alerts_sent', function (Blueprint $table) {
                $table->id();
                $table->string('alert_key', 191)->unique();
                $table->timestamp('sent_at');
            });
        }

        if (! Schema::hasColumn('offline_activities', 'mode')) {
            Schema::table('offline_activities', function (Blueprint $table) {
                $table->string('mode', 20)->nullable()->after('type'); // individual (null) | team
            });
        }
        if (! Schema::hasColumn('offline_activity_submissions', 'team_id')) {
            Schema::table('offline_activity_submissions', function (Blueprint $table) {
                $table->foreignId('team_id')->nullable()->after('student_id')->constrained('cohort_teams')->nullOnDelete();
                $table->json('member_scores')->nullable()->after('feedback');
            });
        }
        if (! Schema::hasColumn('offline_course_groups', 'discipline_policy')) {
            Schema::table('offline_course_groups', function (Blueprint $table) {
                $table->json('discipline_policy')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('offline_course_groups', 'discipline_policy')) {
            Schema::table('offline_course_groups', fn (Blueprint $t) => $t->dropColumn('discipline_policy'));
        }
        if (Schema::hasColumn('offline_activity_submissions', 'team_id')) {
            Schema::table('offline_activity_submissions', function (Blueprint $t) {
                $t->dropConstrainedForeignId('team_id');
                $t->dropColumn('member_scores');
            });
        }
        if (Schema::hasColumn('offline_activities', 'mode')) {
            Schema::table('offline_activities', fn (Blueprint $t) => $t->dropColumn('mode'));
        }
        Schema::dropIfExists('cohort_alerts_sent');
        Schema::dropIfExists('cohort_warnings');
        Schema::dropIfExists('cohort_discipline_events');
        Schema::dropIfExists('cohort_team_members');
        Schema::dropIfExists('cohort_teams');
    }
};
