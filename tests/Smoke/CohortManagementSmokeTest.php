<?php

namespace Tests\Smoke;

use App\Domains\Offline\Models\CohortDisciplineEvent;
use App\Domains\Offline\Models\CohortTeam;
use App\Domains\Offline\Models\CohortWarning;
use App\Domains\Offline\Models\OfflineActivity;
use App\Domains\Offline\Models\OfflineActivitySubmission;
use App\Domains\Offline\Models\OfflineAttendance;
use App\Domains\Offline\Models\OfflineCourse;
use App\Domains\Offline\Models\OfflineCourseEnrollment;
use App\Domains\Offline\Models\OfflineCourseGroup;
use App\Domains\Offline\Models\OfflineGroupSession;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * إدارة طلاب الدفعات (الجروب المختلط أونلاين + أوفلاين) من أول الفرق لحد الإنذارات والتقارير،
 * وظهور كل حاجة عند الطالب. كل حاجة بتترجع بعد الاختبار (DatabaseTransactions في SmokeTestCase).
 */
class CohortManagementSmokeTest extends SmokeTestCase
{
    private User $instructor;

    private OfflineCourseGroup $group;

    /** @var array<int, User> */
    private array $offline = [];

    /** @var array<int, User> */
    private array $online = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['cohort.whatsapp_enabled' => false]);

        $this->instructor = $this->user('instructor');
        $course = OfflineCourse::forceCreate(['title' => 'Smoke Cohort Course '.Str::random(5), 'instructor_id' => $this->instructor->id, 'status' => 'active']);
        $this->group = OfflineCourseGroup::forceCreate([
            'offline_course_id' => $course->id, 'instructor_id' => $this->instructor->id, 'name' => 'Smoke Group '.Str::random(4),
            'status' => 'active', 'is_active' => true, 'max_students' => 20, 'max_students_online' => 20, 'start_date' => now()->subMonth()->toDateString(),
        ]);
        foreach (range(1, 3) as $i) {
            $this->offline[] = $this->student('offline');
            $this->online[] = $this->student('online');
        }
    }

    /* ------------------------------------------------------------------ */

    public function test_instructor_pages_open_for_the_group_instructor_only(): void
    {
        $this->makeSession(-3);
        $this->actingAs($this->instructor)->get('/instructor/cohorts')->assertOk()->assertSee($this->group->name);
        foreach (['overview', 'students', 'teams', 'sessions', 'tasks', 'reports'] as $tab) {
            $this->actingAs($this->instructor)->get("/instructor/cohorts/{$this->group->id}?tab={$tab}")
                ->assertOk()->assertSee('data-cohort-record', false);
        }
        $this->actingAs($this->instructor)->get("/instructor/cohorts/{$this->group->id}/tasks/create")->assertOk();

        $stranger = $this->user('instructor');
        $this->actingAs($stranger)->get("/instructor/cohorts/{$this->group->id}")->assertForbidden();
        $this->actingAs($stranger)->get('/instructor/cohorts')->assertOk()->assertDontSee($this->group->name);
        // الطالب بيترد من middleware الأدوار الموجود (تحويل) قبل ما يوصل للصفحة
        $this->assertContains($this->actingAs($this->offline[0])->get("/instructor/cohorts/{$this->group->id}")->status(), [302, 403]);
    }

    public function test_auto_split_mixes_online_and_offline_and_leader_must_be_a_member(): void
    {
        $this->actingAs($this->instructor)->post("/instructor/cohorts/{$this->group->id}/teams/auto", ['count' => 3])->assertRedirect();
        $teams = CohortTeam::where('offline_course_group_id', $this->group->id)->with('members')->get();
        $this->assertCount(3, $teams);
        foreach ($teams as $team) {
            $ids = $team->members->pluck('id')->all();
            $this->assertCount(2, $ids);
            $channels = OfflineCourseEnrollment::where('group_id', $this->group->id)->whereIn('user_id', $ids)->pluck('enrollment_channel')->unique()->sort()->values()->all();
            $this->assertSame(['offline', 'online'], $channels, 'each team should mix online and offline students');
        }

        $team = $teams->first();
        $outsider = $teams->last()->members->first();
        $this->actingAs($this->instructor)->put("/instructor/cohorts/{$this->group->id}/teams/{$team->id}", ['name' => 'Alpha', 'leader_id' => $outsider->id])
            ->assertSessionHasErrors('leader_id');
        $leader = $team->members->first();
        $this->actingAs($this->instructor)->put("/instructor/cohorts/{$this->group->id}/teams/{$team->id}", ['name' => 'Alpha', 'leader_id' => $leader->id])->assertRedirect();
        $this->assertSame($leader->id, (int) $team->fresh()->leader_id);

        // نقل القائد لفريق تاني بيشيله من القيادة، وكل طالب في فريق واحد بس
        $this->actingAs($this->instructor)->post("/instructor/cohorts/{$this->group->id}/teams/assign", ['team' => [$leader->id => $teams->last()->id]])->assertRedirect();
        $this->assertNull($team->fresh()->leader_id);
        $this->assertSame(1, DB::table('cohort_team_members')->where('offline_course_group_id', $this->group->id)->where('user_id', $leader->id)->count());

        // طالب من برّه الجروب مايتضافش
        $outside = $this->user('student');
        $this->actingAs($this->instructor)->post("/instructor/cohorts/{$this->group->id}/teams/assign", ['team' => [$outside->id => $team->id]]);
        $this->assertFalse(DB::table('cohort_team_members')->where('user_id', $outside->id)->exists());
    }

    public function test_one_sheet_for_online_and_offline_and_absence_costs_points_and_notifies(): void
    {
        $s = $this->makeSession(-1);
        $html = $this->actingAs($this->instructor)->get("/instructor/cohorts/{$this->group->id}/sessions/{$s->id}/attendance")->assertOk()->getContent();
        foreach (array_merge($this->offline, $this->online) as $st) {
            $this->assertStringContainsString('name="status['.$st->id.']"', $html);
        }

        $absent = $this->online[0];
        $late = $this->offline[0];
        $stranger = $this->user('student');
        $this->markAll($s, [$absent->id => 'absent', $late->id => 'late', $stranger->id => 'absent'])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertSame(6, OfflineAttendance::where('offline_group_session_id', $s->id)->count());
        $this->assertFalse(OfflineAttendance::where('student_id', $stranger->id)->exists());
        $this->assertSame(-10, (int) CohortDisciplineEvent::where('student_id', $absent->id)->where('kind', 'absent')->value('points'));
        $this->assertSame(-3, (int) CohortDisciplineEvent::where('student_id', $late->id)->where('kind', 'late')->value('points'));
        $this->assertTrue(Notification::where('user_id', $absent->id)->where('title', 'like', '%غياب%')->exists());

        // التصحيح: الغياب بقى حضور → الخصم بيتشال
        $this->markAll($s, [$late->id => 'late']);
        $this->assertFalse(CohortDisciplineEvent::where('student_id', $absent->id)->where('kind', 'absent')->exists());
        $this->assertSame(1, CohortDisciplineEvent::where('student_id', $late->id)->count(), 'sync must be idempotent');
    }

    public function test_warnings_escalate_and_reach_instructor_and_admin(): void
    {
        $admin = $this->user('admin');
        $st = $this->offline[1];
        $sessions = collect(range(1, 5))->map(fn ($i) => $this->makeSession(-$i * 2));

        $this->markAll($sessions[0], [$st->id => 'absent']);
        $this->markAll($sessions[1], [$st->id => 'absent']);
        $this->assertTrue(CohortWarning::where('student_id', $st->id)->where('level', 'notice')->exists());
        $this->assertFalse(CohortWarning::where('student_id', $st->id)->where('level', 'warning')->exists());

        $this->markAll($sessions[2], [$st->id => 'absent']);
        $this->assertTrue(CohortWarning::where('student_id', $st->id)->where('level', 'warning')->exists());
        $this->assertTrue(Notification::where('user_id', $this->instructor->id)->where('title', 'like', '%'.$st->name.'%')->exists(), 'instructor gets the warning');

        // 3 من 3 سيشنات متسجّلة لسه أقل من الحد الأدنى (4) لـ «في خطر» بالنسبة… نسجّل الرابعة
        $this->markAll($sessions[3], []);
        $this->assertTrue(CohortWarning::where('student_id', $st->id)->where('level', 'at_risk')->exists(), '3 of 4 held sessions absent > 25%');
        $this->assertTrue(Notification::where('user_id', $admin->id)->where('title', 'like', '%في خطر%')->exists(), 'admins get at-risk');
        $this->assertSame(1, CohortWarning::where('student_id', $st->id)->where('level', 'warning')->count(), 'one warning per level');

        // الطالب شايف الإنذار، والإدارة بتقرر
        $this->actingAs($st)->get("/my-cohort/{$this->group->id}")->assertOk()->assertSee('في خطر');
        $this->actingAs($admin)->get('/admin/cohorts')->assertOk()->assertSee($st->name);
        $w = CohortWarning::where('student_id', $st->id)->where('level', 'at_risk')->first();
        $this->actingAs($this->instructor)->post("/instructor/cohorts/{$this->group->id}/warnings/{$w->id}/resolve", ['resolution' => 'certificate_hold'])->assertSessionHasErrors('resolution');
        $this->actingAs($admin)->post("/admin/cohorts/warnings/{$w->id}/resolve", ['resolution' => 'certificate_hold', 'note' => 'غياب كتير'])->assertRedirect();
        $this->assertSame('certificate_hold', $w->fresh()->resolution);
    }

    public function test_individual_task_flow_from_instructor_to_student_and_missed_deadline(): void
    {
        $this->actingAs($this->instructor)->post("/instructor/cohorts/{$this->group->id}/tasks", [
            'title' => 'Smoke Individual', 'description' => 'اعمل تحليل', 'mode' => 'individual', 'type' => 'assignment',
            'due_date' => now()->addDays(3)->toDateString(), 'max_score' => 10, 'status' => 'published',
        ])->assertRedirect();
        $task = OfflineActivity::where('title', 'Smoke Individual')->firstOrFail();
        $this->assertNull($task->mode);
        $st = $this->online[1];
        $this->assertTrue(Notification::where('user_id', $st->id)->where('title', 'like', '%Smoke Individual%')->exists());

        $this->actingAs($st)->get("/my-cohort/{$this->group->id}")->assertOk()->assertSee('Smoke Individual')->assertSee('مستنية تسليم');
        $this->actingAs($st)->post("/my-cohort/{$this->group->id}/tasks/{$task->id}/submit", ['submission_content' => 'الحل'])->assertRedirect();
        $sub = OfflineActivitySubmission::where('activity_id', $task->id)->where('student_id', $st->id)->firstOrFail();

        $this->actingAs($this->instructor)->get("/instructor/cohorts/{$this->group->id}/tasks/{$task->id}")->assertOk()->assertSee('الحل');
        $this->actingAs($this->instructor)->post("/instructor/cohorts/{$this->group->id}/tasks/{$task->id}/grade/{$sub->id}", ['score' => 8, 'status' => 'graded', 'feedback' => 'ممتاز'])->assertRedirect();
        $this->actingAs($st)->get("/my-cohort/{$this->group->id}/tasks/{$task->id}")->assertOk()->assertSee('ممتاز');

        // الميعاد عدّى: اللي ماسلّمش يتخصم منه، واللي سلّم لأ
        $task->forceFill(['due_date' => now()->subDays(2)->toDateString()])->save();
        Artisan::call('cohort:scan', ['--group' => $this->group->id]);
        $this->assertSame(-10, (int) CohortDisciplineEvent::where('student_id', $this->offline[0]->id)->where('kind', 'task_missed')->value('points'));
        $this->assertFalse(CohortDisciplineEvent::where('student_id', $st->id)->where('kind', 'task_missed')->exists());
    }

    public function test_team_task_only_the_leader_submits_and_excluded_member_loses_points(): void
    {
        $team = CohortTeam::create(['offline_course_group_id' => $this->group->id, 'name' => 'Smoke Team', 'color' => '#0F7C8C']);
        $leader = $this->offline[0];
        $member = $this->offline[1]; // حضوري عشان نجرّب كمان الصفحة القديمة /offline-courses
        $lazy = $this->online[1];
        foreach ([$leader, $member, $lazy] as $u) {
            DB::table('cohort_team_members')->insert(['cohort_team_id' => $team->id, 'offline_course_group_id' => $this->group->id, 'user_id' => $u->id, 'created_at' => now(), 'updated_at' => now()]);
        }
        $team->update(['leader_id' => $leader->id]);

        $this->actingAs($this->instructor)->post("/instructor/cohorts/{$this->group->id}/tasks", [
            'title' => 'Smoke Team Project', 'mode' => 'team', 'type' => 'project',
            'due_date' => now()->addDays(5)->toDateString(), 'max_score' => 20, 'status' => 'published',
        ])->assertRedirect();
        $task = OfflineActivity::where('title', 'Smoke Team Project')->firstOrFail();
        $this->assertSame('team', $task->mode);

        // العضو مايقدرش يسلّم، ولا من الصفحة القديمة
        $this->actingAs($member)->get("/my-cohort/{$this->group->id}/tasks/{$task->id}")->assertOk()->assertSee('هو اللي بيسلّم');
        $this->actingAs($member)->post("/my-cohort/{$this->group->id}/tasks/{$task->id}/submit", ['submission_content' => 'x'])->assertSessionHasErrors();
        $this->actingAs($member)->post("/offline-courses/{$this->group->offline_course_id}/activities/{$task->id}/submit", ['submission_content' => 'x'])->assertRedirect();
        $this->assertFalse(OfflineActivitySubmission::where('activity_id', $task->id)->exists());

        // القائد بيسلّم باسم الفريق، والأعضاء بيوصلهم إشعار وبيشوفوا التسليم
        $this->actingAs($leader)->post("/my-cohort/{$this->group->id}/tasks/{$task->id}/submit", ['submission_content' => 'شغل الفريق'])->assertRedirect();
        $sub = OfflineActivitySubmission::where('activity_id', $task->id)->where('team_id', $team->id)->firstOrFail();
        $this->assertTrue(Notification::where('user_id', $member->id)->where('title', 'like', '%فريقك سلّم%')->exists());
        $this->actingAs($member)->get("/my-cohort/{$this->group->id}/tasks/{$task->id}")->assertSee('شغل الفريق');

        // التصحيح: عضو ماشاركش
        $this->actingAs($this->instructor)->post("/instructor/cohorts/{$this->group->id}/tasks/{$task->id}/grade/{$sub->id}", [
            'score' => 18, 'status' => 'graded', 'excluded' => [$lazy->id],
        ])->assertRedirect();
        $this->assertTrue($sub->fresh()->memberExcluded($lazy->id));
        // الميعاد يخلص (والتسليم كان قبله في الميعاد)
        $sub->forceFill(['submitted_at' => now()->subDays(3)])->save();
        $task->forceFill(['due_date' => now()->subDays(2)->toDateString()])->save();
        Artisan::call('cohort:scan', ['--group' => $this->group->id]);
        $this->assertTrue(CohortDisciplineEvent::where('student_id', $lazy->id)->where('kind', 'team_excluded')->exists());
        $this->assertFalse(CohortDisciplineEvent::where('student_id', $member->id)->exists(), 'member who took part loses nothing');
        $this->actingAs($lazy)->get("/my-cohort/{$this->group->id}/tasks/{$task->id}")->assertSee('ماشاركتش');
        $this->actingAs($member)->get("/my-cohort/{$this->group->id}")->assertOk()->assertSee('18');
    }

    public function test_student_page_shows_team_points_and_attendance_and_is_private(): void
    {
        $team = CohortTeam::create(['offline_course_group_id' => $this->group->id, 'name' => 'Smoke Visible Team', 'leader_id' => null]);
        $st = $this->online[2];
        DB::table('cohort_team_members')->insert(['cohort_team_id' => $team->id, 'offline_course_group_id' => $this->group->id, 'user_id' => $st->id, 'created_at' => now(), 'updated_at' => now()]);
        $s = $this->makeSession(-1);
        $this->markAll($s, [$st->id => 'absent']);

        $this->actingAs($st)->get("/my-cohort/{$this->group->id}")->assertOk()
            ->assertSee('Smoke Visible Team')->assertSee('90')->assertSee('غياب')->assertSee('data-student-cohort', false);
        $this->actingAs($st)->get('/my-cohort')->assertRedirect("/my-cohort/{$this->group->id}");
        // صفحة الكورس القديمة (للحضوري) فيها مدخل «التزامي وفريقي»
        $this->actingAs($this->offline[0])->get("/offline-courses/{$this->group->offline_course_id}")->assertOk()->assertSee('data-cohort-link', false);

        $other = $this->user('student');
        $this->actingAs($other)->get("/my-cohort/{$this->group->id}")->assertNotFound();
    }

    public function test_scan_reminds_once_escalates_to_admin_and_reminds_due_tasks(): void
    {
        $admin = $this->user('admin');
        $old = $this->makeSession(-3); // خلصت من 3 أيام ومحدش سجّل
        OfflineActivity::forceCreate([
            'offline_course_id' => $this->group->offline_course_id, 'group_id' => $this->group->id, 'instructor_id' => $this->instructor->id,
            'title' => 'Smoke Due Today', 'type' => 'assignment', 'due_date' => now()->toDateString(), 'max_score' => 10, 'status' => 'published', 'is_active' => true,
        ]);

        Artisan::call('cohort:scan', ['--group' => $this->group->id]);
        Artisan::call('cohort:scan', ['--group' => $this->group->id]);

        $this->assertSame(1, Notification::where('user_id', $this->instructor->id)->where('title', 'like', 'سجّل حضور%')->count(), 'instructor reminded once');
        $this->assertSame(1, Notification::where('user_id', $admin->id)->where('title', 'like', 'حضور ماتسجّلش%')->count(), 'admin escalated once');
        $this->assertSame(1, Notification::where('user_id', $this->offline[2]->id)->where('title', 'like', '%Smoke Due Today%')->count(), 'student reminded once');

        // الرئيسية والشريط بيوضحوا الحضور المتأخر
        $this->actingAs($this->instructor)->get('/dashboard')->assertOk()->assertSee('data-attendance-due="'.$old->id.'"', false);
    }

    public function test_manual_adjustment_export_and_whatsapp_off_by_default(): void
    {
        $st = $this->offline[2];
        $this->actingAs($this->instructor)->post("/instructor/cohorts/{$this->group->id}/students/{$st->id}/adjust", ['points' => 5, 'note' => 'ساعد زمايله'])->assertRedirect();
        $this->actingAs($this->instructor)->post("/instructor/cohorts/{$this->group->id}/students/{$st->id}/adjust", ['points' => 5, 'note' => ''])->assertSessionHasErrors('note');
        $this->assertSame(5, (int) CohortDisciplineEvent::where('student_id', $st->id)->where('kind', 'bonus')->sum('points'));
        $this->actingAs($this->instructor)->get("/instructor/cohorts/{$this->group->id}/students/{$st->id}")->assertOk()->assertSee('105')->assertSee('ساعد زمايله');

        $res = $this->actingAs($this->instructor)->get("/instructor/cohorts/{$this->group->id}/export");
        $res->assertOk();
        $this->assertStringContainsString('spreadsheetml', $res->headers->get('Content-Type'));

        $this->assertSame('disabled', app(\App\Domains\Offline\Services\CohortNotifier::class)->whatsapp($st, 'test'));
    }

    /* ------------------------------------------------------------------ */

    private function markAll(OfflineGroupSession $s, array $overrides)
    {
        $status = [];
        foreach (array_merge($this->offline, $this->online) as $st) {
            $status[$st->id] = 'present';
        }
        foreach ($overrides as $id => $v) {
            $status[$id] = $v;
        }

        return $this->actingAs($this->instructor)->post("/instructor/cohorts/{$this->group->id}/sessions/{$s->id}/attendance", ['status' => $status]);
    }

    private function makeSession(int $daysFromNow): OfflineGroupSession
    {
        return OfflineGroupSession::forceCreate([
            'group_id' => $this->group->id, 'title' => 'Smoke Session', 'session_date' => now()->addDays($daysFromNow)->toDateString(),
            'start_time' => '10:00:00', 'end_time' => '12:00:00', 'duration_minutes' => 120, 'status' => 'scheduled', 'instructor_id' => $this->instructor->id,
        ]);
    }

    private function student(string $channel): User
    {
        $u = $this->user('student');
        OfflineCourseEnrollment::forceCreate([
            'user_id' => $u->id, 'offline_course_id' => $this->group->offline_course_id, 'group_id' => $this->group->id,
            'enrollment_channel' => $channel, 'status' => 'active', 'enrolled_at' => now()->subMonths(2),
        ]);

        return $u;
    }

    private function user(string $role): User
    {
        return User::forceCreate([
            'name' => "Smoke {$role} ".Str::random(4), 'email' => 'smoke-'.$role.'-'.Str::lower(Str::random(8)).'@example.test',
            'phone' => '+2010'.random_int(10000000, 99999999), 'password' => Hash::make('password'), 'role' => $role, 'is_active' => true,
        ]);
    }
}
