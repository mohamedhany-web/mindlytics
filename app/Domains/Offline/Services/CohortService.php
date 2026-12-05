<?php

namespace App\Domains\Offline\Services;

use App\Domains\Offline\Models\CohortDisciplineEvent;
use App\Domains\Offline\Models\CohortTeam;
use App\Domains\Offline\Models\CohortTeamMember;
use App\Domains\Offline\Models\CohortWarning;
use App\Domains\Offline\Models\OfflineActivity;
use App\Domains\Offline\Models\OfflineActivitySubmission;
use App\Domains\Offline\Models\OfflineAttendance;
use App\Domains\Offline\Models\OfflineCourseEnrollment;
use App\Domains\Offline\Models\OfflineCourseGroup;
use App\Domains\Offline\Models\OfflineGroupSession;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * إدارة طلاب الدفعة (الجروب المختلط أونلاين + أوفلاين): الطلاب، الفرق، السيشنات، والأرقام.
 * القراءة هنا؛ الكتابة الوحيدة هي الفرق.
 */
class CohortService
{
    /* ----------------------------- الوصول ----------------------------- */

    /** الجروبات اللي المدرّب مسؤول عنها: مدرّب الجروب، أو مدرّب الكورس لو الجروب مالوش مدرّب. */
    public function groupsFor(User $instructor): Collection
    {
        return OfflineCourseGroup::query()
            ->with('course:id,title,instructor_id')
            ->where(function ($q) use ($instructor) {
                $q->where('instructor_id', $instructor->id)
                    ->orWhere(function ($q2) use ($instructor) {
                        $q2->whereNull('instructor_id')->whereHas('course', fn ($c) => $c->where('instructor_id', $instructor->id));
                    });
            })
            ->orderByRaw("FIELD(status, 'active', 'completed', 'cancelled')")
            ->orderByDesc('start_date')
            ->get();
    }

    public function canManage(User $user, OfflineCourseGroup $group): bool
    {
        if (in_array($user->role, ['admin', 'super_admin'], true)) {
            return true;
        }
        if ((int) $group->instructor_id === (int) $user->id) {
            return true;
        }

        return ! $group->instructor_id && (int) optional($group->course)->instructor_id === (int) $user->id;
    }

    /**
     * السيشنات اللي خلصت ومحدش سجّل حضورها، في كل جروبات المدرّب (آخر 30 يوم).
     *
     * @return Collection<int, array{group: OfflineCourseGroup, session: OfflineGroupSession}>
     */
    public function attendanceDueFor(User $instructor): Collection
    {
        $out = collect();
        foreach ($this->groupsFor($instructor)->where('status', 'active') as $group) {
            foreach ($this->sessionsWithMarking($group) as $s) {
                if ($s->needs_marking && $s->ends_at->gte(now()->subDays(30))) {
                    $out->push(['group' => $group, 'session' => $s]);
                }
            }
        }

        return $out->sortBy(fn ($r) => $r['session']->ends_at)->values();
    }

    /* ----------------------------- الطلاب ----------------------------- */

    /** الطلاب النشطين في الجروب (أونلاين وأوفلاين) مع قناة كل واحد. */
    public function enrollments(OfflineCourseGroup $group): Collection
    {
        return OfflineCourseEnrollment::query()
            ->where('group_id', $group->id)
            ->where('status', 'active')
            ->with('student:id,name,email,phone')
            ->get()
            ->filter(fn ($e) => $e->student)
            ->unique('user_id')
            ->sortBy(fn ($e) => $e->student->name)
            ->values();
    }

    public function studentIds(OfflineCourseGroup $group): Collection
    {
        return $this->enrollments($group)->pluck('user_id')->map(fn ($id) => (int) $id)->values();
    }

    /* ----------------------------- السيشنات ----------------------------- */

    public function sessions(OfflineCourseGroup $group): Collection
    {
        return OfflineGroupSession::where('group_id', $group->id)
            ->orderBy('session_date')->orderBy('start_time')->get();
    }

    /** لحظة نهاية السيشن (التاريخ + وقت النهاية، أو البداية + المدة، أو آخر اليوم). */
    public function sessionEnd(OfflineGroupSession $session): Carbon
    {
        $date = Carbon::parse($session->session_date)->startOfDay();
        if ($session->end_time) {
            return $date->copy()->setTimeFromTimeString((string) $session->end_time);
        }
        if ($session->start_time) {
            return $date->copy()->setTimeFromTimeString((string) $session->start_time)->addMinutes((int) ($session->duration_minutes ?: 120));
        }

        return $date->copy()->endOfDay();
    }

    public function sessionStart(OfflineGroupSession $session): Carbon
    {
        $date = Carbon::parse($session->session_date)->startOfDay();

        return $session->start_time ? $date->setTimeFromTimeString((string) $session->start_time) : $date;
    }

    /** السيشن اتعملت (مش ملغية وعدّى وقت نهايتها أو اتعلّمت completed). */
    public function isHeld(OfflineGroupSession $session): bool
    {
        if ($session->status === 'cancelled') {
            return false;
        }

        return $session->status === 'completed' || $this->sessionEnd($session)->isPast();
    }

    /** السيشنات اللي اتعملت ومعاها عدد اللي اتسجّل حضورهم. */
    public function sessionsWithMarking(OfflineCourseGroup $group): Collection
    {
        $sessions = $this->sessions($group);
        $counts = OfflineAttendance::query()
            ->whereIn('offline_group_session_id', $sessions->pluck('id'))
            ->select('offline_group_session_id', DB::raw('count(*) as c'))
            ->groupBy('offline_group_session_id')
            ->pluck('c', 'offline_group_session_id');
        $students = $this->studentIds($group)->count();

        return $sessions->map(function ($s) use ($counts, $students) {
            $s->setAttribute('marked_count', (int) ($counts[$s->id] ?? 0));
            $s->setAttribute('student_count', $students);
            $s->setAttribute('is_held', $this->isHeld($s));
            $s->setAttribute('needs_marking', $s->is_held && (int) ($counts[$s->id] ?? 0) === 0 && $students > 0);
            $s->setAttribute('ends_at', $this->sessionEnd($s));

            return $s;
        });
    }

    /* ----------------------------- السياسة ----------------------------- */

    public function policy(OfflineCourseGroup $group): array
    {
        $base = config('cohort');
        $custom = is_array($group->discipline_policy) ? $group->discipline_policy : [];

        return array_replace_recursive($base, array_intersect_key($custom, array_flip(['base_points', 'points', 'warnings'])));
    }

    /* ----------------------------- الفرق ----------------------------- */

    /** فريق كل طالب في الجروب: [user_id => CohortTeam] */
    public function teamOf(OfflineCourseGroup $group): Collection
    {
        $teams = CohortTeam::where('offline_course_group_id', $group->id)->get()->keyBy('id');

        return CohortTeamMember::where('offline_course_group_id', $group->id)->get()
            ->mapWithKeys(fn ($m) => [(int) $m->user_id => $teams[$m->cohort_team_id] ?? null])
            ->filter();
    }

    public function createTeam(OfflineCourseGroup $group, string $name, User $by): CohortTeam
    {
        $n = CohortTeam::where('offline_course_group_id', $group->id)->count();

        return CohortTeam::create([
            'offline_course_group_id' => $group->id,
            'name' => $name,
            'color' => CohortTeam::COLORS[$n % count(CohortTeam::COLORS)],
            'created_by' => $by->id,
        ]);
    }

    /**
     * حفظ توزيع الطلاب على الفرق: [user_id => team_id|null]. الطلاب برّه الجروب أو فرق مش تبعه بتتجاهل.
     * القائد لازم يكون عضو في فريقه؛ لو خرج بيتشال.
     */
    public function assignMembers(OfflineCourseGroup $group, array $assignment): void
    {
        $allowedStudents = $this->studentIds($group)->flip();
        $teamIds = CohortTeam::where('offline_course_group_id', $group->id)->pluck('id')->map(fn ($id) => (int) $id)->flip();

        DB::transaction(function () use ($group, $assignment, $allowedStudents, $teamIds) {
            foreach ($assignment as $userId => $teamId) {
                $userId = (int) $userId;
                if (! isset($allowedStudents[$userId])) {
                    continue;
                }
                $teamId = $teamId ? (int) $teamId : null;
                if ($teamId && ! isset($teamIds[$teamId])) {
                    continue;
                }
                CohortTeamMember::where('offline_course_group_id', $group->id)->where('user_id', $userId)->delete();
                if ($teamId) {
                    CohortTeamMember::create(['cohort_team_id' => $teamId, 'offline_course_group_id' => $group->id, 'user_id' => $userId]);
                }
            }
            $this->dropLeadersOutsideTeams($group);
        });
    }

    /** تقسيم أوتوماتيك لعدد فرق: بيخلط الأونلاين والأوفلاين في كل فريق. بيستبدل التوزيع الحالي. */
    public function autoSplit(OfflineCourseGroup $group, int $count, User $by): void
    {
        $count = max(1, min(30, $count));
        $enrollments = $this->enrollments($group);
        // أوفلاين الأول بعدين أونلاين، ونوزّع بالتناوب عشان كل فريق ياخد من الاتنين
        $ordered = $enrollments->sortBy(fn ($e) => ($e->enrollment_channel === 'online' ? '1' : '0').$e->student->name)->values();

        DB::transaction(function () use ($group, $count, $ordered, $by) {
            $teams = CohortTeam::where('offline_course_group_id', $group->id)->orderBy('id')->get();
            for ($i = $teams->count(); $i < $count; $i++) {
                $teams->push($this->createTeam($group, 'فريق '.($i + 1), $by));
            }
            $teams = $teams->take($count)->values();
            CohortTeamMember::where('offline_course_group_id', $group->id)->delete();
            foreach ($ordered as $i => $e) {
                $team = $teams[$i % $count];
                CohortTeamMember::create(['cohort_team_id' => $team->id, 'offline_course_group_id' => $group->id, 'user_id' => $e->user_id]);
            }
            $this->dropLeadersOutsideTeams($group);
        });
    }

    private function dropLeadersOutsideTeams(OfflineCourseGroup $group): void
    {
        foreach (CohortTeam::where('offline_course_group_id', $group->id)->whereNotNull('leader_id')->get() as $team) {
            $isMember = CohortTeamMember::where('cohort_team_id', $team->id)->where('user_id', $team->leader_id)->exists();
            if (! $isMember) {
                $team->update(['leader_id' => null]);
            }
        }
    }

    /* ----------------------------- المهام ----------------------------- */

    /** مهام الجروب: المربوطة بيه أو العامة على الكورس كله. */
    public function tasks(OfflineCourseGroup $group): Collection
    {
        return OfflineActivity::query()
            ->where('offline_course_id', $group->offline_course_id)
            ->where(fn ($q) => $q->whereNull('group_id')->orWhere('group_id', $group->id))
            ->orderByDesc('due_date')->orderByDesc('id')
            ->get();
    }

    /** لحظة انتهاء ميعاد التسليم (due_date تاريخ بس، فآخر اليوم). */
    public function taskDue(OfflineActivity $task): ?Carbon
    {
        return $task->due_date ? Carbon::parse($task->due_date)->endOfDay() : null;
    }

    /** تسليم الطالب في المهمة: الفردي بتاعه، أو تسليم فريقه لو مهمة فريق. */
    public function submissionFor(OfflineActivity $task, int $studentId, ?CohortTeam $team): ?OfflineActivitySubmission
    {
        if ($task->isTeamTask() && $team) {
            return OfflineActivitySubmission::where('activity_id', $task->id)->where('team_id', $team->id)->first();
        }

        return OfflineActivitySubmission::where('activity_id', $task->id)->where('student_id', $studentId)->first();
    }

    /* ----------------------------- الأرقام ----------------------------- */

    /**
     * أرقام كل طالب في الجروب: الحضور، المهام، النقاط، أعلى إنذار مفتوح.
     *
     * @return Collection<int, array>
     */
    public function studentMetrics(OfflineCourseGroup $group): Collection
    {
        $enrollments = $this->enrollments($group);
        $ids = $enrollments->pluck('user_id');
        $sessions = $this->sessions($group)->filter(fn ($s) => $this->isHeld($s));
        $sessionIds = $sessions->pluck('id');
        $att = OfflineAttendance::whereIn('offline_group_session_id', $sessionIds)->whereIn('student_id', $ids)
            ->get(['student_id', 'status'])->groupBy('student_id');
        $policy = $this->policy($group);
        $points = CohortDisciplineEvent::where('offline_course_group_id', $group->id)
            ->select('student_id', DB::raw('sum(points) as p'))->groupBy('student_id')->pluck('p', 'student_id');
        $taskEvents = CohortDisciplineEvent::where('offline_course_group_id', $group->id)
            ->whereIn('kind', ['task_missed', 'task_late', 'team_excluded'])
            ->select('student_id', 'kind', DB::raw('count(*) as c'))->groupBy('student_id', 'kind')->get()
            ->groupBy('student_id');
        $warnings = CohortWarning::where('offline_course_group_id', $group->id)->whereNull('resolved_at')->get()->groupBy('student_id');
        $teams = $this->teamOf($group);
        $dueTasks = $this->tasks($group)->filter(fn ($t) => in_array($t->status, ['published', 'completed'], true)
            && ($due = $this->taskDue($t)) && $due->isPast())->count();

        return $enrollments->map(function ($e) use ($att, $sessions, $policy, $points, $taskEvents, $warnings, $teams, $dueTasks) {
            $rows = $att[$e->user_id] ?? collect();
            $by = $rows->countBy('status');
            $held = $sessions->count();
            $absent = (int) ($by['absent'] ?? 0);
            $excused = (int) ($by['excused'] ?? 0);
            $attended = (int) ($by['present'] ?? 0) + (int) ($by['late'] ?? 0);
            // النسب على السيشنات اللي اتسجّل فيها حضور الطالب بس (اللي ماتسجّلتش مش ذنبه)
            $marked = $rows->count();
            $countable = max(0, $marked - $excused);
            $tEv = ($taskEvents[$e->user_id] ?? collect())->pluck('c', 'kind');
            $missed = (int) ($tEv['task_missed'] ?? 0) + (int) ($tEv['team_excluded'] ?? 0);
            $open = ($warnings[$e->user_id] ?? collect())->sortByDesc(fn ($w) => CohortWarning::LEVELS[$w->level] ?? 0)->first();

            return [
                'enrollment' => $e,
                'student' => $e->student,
                'channel' => $e->enrollment_channel === 'online' ? 'online' : 'offline',
                'team' => $teams[(int) $e->user_id] ?? null,
                'held' => $held,
                'present' => (int) ($by['present'] ?? 0),
                'late' => (int) ($by['late'] ?? 0),
                'absent' => $absent,
                'excused' => $excused,
                'unmarked' => max(0, $held - $rows->count()),
                'attendance_rate' => $countable ? round($attended / $countable * 100) : null,
                'marked' => $marked,
                'absence_rate' => $countable ? $absent / $countable : 0,
                'tasks_due' => $dueTasks,
                'tasks_missed' => $missed,
                'tasks_late' => (int) ($tEv['task_late'] ?? 0),
                'score' => (int) $policy['base_points'] + (int) ($points[$e->user_id] ?? 0),
                'warning' => $open,
            ];
        })->values();
    }
}
