<?php

namespace App\Domains\Offline\Services;

use App\Domains\Offline\Models\CohortDisciplineEvent;
use App\Domains\Offline\Models\CohortWarning;
use App\Domains\Offline\Models\OfflineActivitySubmission;
use App\Domains\Offline\Models\OfflineAttendance;
use App\Domains\Offline\Models\OfflineCourseGroup;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * محرّك نقاط الالتزام والإنذارات.
 *
 * - الحركات المحسوبة (غياب، تأخير، مهمة ماتسلّمتش/متأخرة، ماشاركش في الفريق) بتتزامن مع مصدرها:
 *   لو المدرّب صحّح الغياب لحضور، الخصم بيتشال. التزامن idempotent (مفتاح فريد على المصدر).
 * - الحركات اليدوية (مكافأة/خصم) مش بتتلمس.
 * - الإنذار بيتعمل مرة واحدة لكل مستوى، وبيفضل لحد ما الإدارة/المدرّب يقفلوه.
 */
class CohortDisciplineService
{
    public function __construct(private CohortService $cohort, private CohortNotifier $notifier)
    {
    }

    /** @return array{created:int, removed:int, warnings:int} */
    public function sync(OfflineCourseGroup $group): array
    {
        $policy = $this->cohort->policy($group);
        $enrollments = $this->cohort->enrollments($group)->keyBy('user_id');
        $studentIds = $enrollments->keys()->map(fn ($id) => (int) $id);
        $expected = [];

        // 1) الحضور
        $sessions = $this->cohort->sessions($group)->keyBy('id');
        if ($studentIds->isNotEmpty() && $sessions->isNotEmpty()) {
            $records = OfflineAttendance::whereIn('offline_group_session_id', $sessions->keys())
                ->whereIn('student_id', $studentIds)->whereIn('status', ['absent', 'late'])->get();
            foreach ($records as $r) {
                $s = $sessions[$r->offline_group_session_id] ?? null;
                if (! $s || $s->status === 'cancelled') {
                    continue;
                }
                $this->expect($expected, (int) $r->student_id, $r->status, (int) ($policy['points'][$r->status] ?? 0),
                    'attendance', (int) $r->id, $this->cohort->sessionStart($s), 'سيشن '.Carbon::parse($s->session_date)->format('Y-m-d').($s->title ? ' — '.$s->title : ''));
            }
        }

        // 2) المهام اللي ميعادها عدّى
        $teams = $this->cohort->teamOf($group);
        foreach ($this->cohort->tasks($group) as $task) {
            $due = $this->cohort->taskDue($task);
            if (! $due || ! $due->isPast() || ! in_array($task->status, ['published', 'completed'], true)) {
                continue;
            }
            $subs = OfflineActivitySubmission::where('activity_id', $task->id)->get();
            foreach ($studentIds as $sid) {
                $enr = $enrollments[$sid];
                if ($enr->enrolled_at && Carbon::parse($enr->enrolled_at)->gt($due)) {
                    continue; // اتسجّل بعد الميعاد
                }
                $team = $teams[$sid] ?? null;
                $sub = ($task->isTeamTask() && $team)
                    ? $subs->firstWhere('team_id', $team->id)
                    : $subs->first(fn ($x) => (int) $x->student_id === $sid && ! $x->team_id);
                $label = '«'.$task->title.'»';
                $submitted = $sub && in_array($sub->status, ['submitted', 'graded', 'returned'], true) && $sub->submitted_at;
                if (! $submitted) {
                    $this->expect($expected, $sid, 'task_missed', (int) $policy['points']['task_missed'], 'activity', (int) $task->id, $due, $label);
                } elseif ($task->isTeamTask() && $team && $sub->memberExcluded($sid)) {
                    $this->expect($expected, $sid, 'team_excluded', (int) $policy['points']['team_excluded'], 'activity', (int) $task->id, $due, $label);
                } elseif (Carbon::parse($sub->submitted_at)->gt($due)) {
                    $this->expect($expected, $sid, 'task_late', (int) $policy['points']['task_late'], 'activity', (int) $task->id, Carbon::parse($sub->submitted_at), $label);
                }
            }
        }

        // 3) تزامن مع الموجود
        $existing = CohortDisciplineEvent::where('offline_course_group_id', $group->id)
            ->whereIn('kind', CohortDisciplineEvent::DERIVED)->get()
            ->keyBy(fn ($e) => $this->key((int) $e->student_id, $e->kind, $e->source_type, (int) $e->source_id));

        $created = collect();
        DB::transaction(function () use ($group, $expected, $existing, &$created) {
            foreach ($expected as $key => $row) {
                if ($ev = $existing[$key] ?? null) {
                    if ((int) $ev->points !== $row['points']) {
                        $ev->update(['points' => $row['points']]);
                    }
                    continue;
                }
                // الطالب ممكن يكون عنده نفس المصدر في جروب تاني؟ لا: المصدر (حضور/مهمة) خاص بالجروب ده.
                $created->push(CohortDisciplineEvent::create($row + ['offline_course_group_id' => $group->id]));
            }
            foreach ($existing as $key => $ev) {
                if (! isset($expected[$key])) {
                    $ev->delete(); // اتصحّح (مثلاً الغياب بقى حضور، أو المهمة اتسلّمت)
                }
            }
        });
        $removed = $existing->keys()->diff(array_keys($expected))->count();

        // 4) إشعار بالحركات الجديدة (الحديثة بس)
        $window = now()->subDays((int) config('cohort.notify_window_days', 3));
        foreach ($created as $ev) {
            if ($ev->occurred_at && $ev->occurred_at->gte($window)) {
                $this->notifier->event($group, $ev);
            }
            $ev->forceFill(['notified_at' => now()])->save();
        }

        $warnings = $this->evaluateWarnings($group, $policy);

        return ['created' => $created->count(), 'removed' => $removed, 'warnings' => $warnings];
    }

    private function expect(array &$expected, int $sid, string $kind, int $points, string $sourceType, int $sourceId, ?Carbon $at, string $note): void
    {
        if ($points === 0) {
            return;
        }
        $expected[$this->key($sid, $kind, $sourceType, $sourceId)] = [
            'student_id' => $sid, 'kind' => $kind, 'points' => $points,
            'source_type' => $sourceType, 'source_id' => $sourceId,
            'occurred_at' => $at ?? now(), 'note' => mb_substr($note, 0, 500),
        ];
    }

    private function key(int $sid, string $kind, ?string $type, int $id): string
    {
        return $sid.'|'.$kind.'|'.$type.'|'.$id;
    }

    /** بيعمل الإنذارات الجديدة للمستويات اللي الطالب وصلها، وبيرجع عددها. */
    public function evaluateWarnings(OfflineCourseGroup $group, ?array $policy = null): int
    {
        $policy ??= $this->cohort->policy($group);
        $rules = $policy['warnings'];
        $existing = CohortWarning::where('offline_course_group_id', $group->id)->get()
            ->groupBy('student_id')->map(fn ($rows) => $rows->keyBy('level'));
        $made = 0;

        foreach ($this->cohort->studentMetrics($group) as $m) {
            $sid = (int) $m['student']->id;
            $reached = [];
            if ($m['absent'] >= (int) ($rules['notice']['absences'] ?? PHP_INT_MAX)) {
                $reached['notice'] = $m['absent'].' مرات غياب';
            }
            $w = $rules['warning'] ?? [];
            if ($m['absent'] >= (int) ($w['absences'] ?? PHP_INT_MAX)) {
                $reached['warning'] = $m['absent'].' مرات غياب';
            } elseif (isset($w['score_below']) && $m['score'] < (int) $w['score_below']) {
                $reached['warning'] = 'نقاط الالتزام نزلت لـ '.$m['score'];
            }
            $r = $rules['at_risk'] ?? [];
            if ($m['marked'] >= (int) ($r['min_sessions'] ?? 0) && isset($r['absence_rate']) && $m['absence_rate'] > (float) $r['absence_rate']) {
                $reached['at_risk'] = 'غاب '.round($m['absence_rate'] * 100).'% من السيشنات ('.$m['absent'].' من '.$m['marked'].')';
            } elseif (isset($r['score_below']) && $m['score'] < (int) $r['score_below']) {
                $reached['at_risk'] = 'نقاط الالتزام نزلت لـ '.$m['score'];
            }

            foreach ($reached as $level => $reason) {
                if (isset($existing[$sid][$level])) {
                    continue;
                }
                $warning = CohortWarning::create([
                    'offline_course_group_id' => $group->id, 'student_id' => $sid, 'level' => $level, 'reason' => $reason,
                    'metrics' => ['absent' => $m['absent'], 'held' => $m['held'], 'score' => $m['score'], 'tasks_missed' => $m['tasks_missed']],
                ]);
                $this->notifier->warning($group, $warning);
                $made++;
            }
        }

        return $made;
    }

    /** مكافأة أو خصم يدوي من المدرّب، بسبب مكتوب. */
    public function adjust(OfflineCourseGroup $group, int $studentId, int $points, string $note, User $by): CohortDisciplineEvent
    {
        $ev = CohortDisciplineEvent::create([
            'offline_course_group_id' => $group->id, 'student_id' => $studentId,
            'kind' => $points >= 0 ? 'bonus' : 'deduction', 'points' => $points,
            'note' => mb_substr($note, 0, 500), 'created_by' => $by->id, 'occurred_at' => now(),
        ]);
        $this->notifier->event($group, $ev);
        $ev->forceFill(['notified_at' => now()])->save();
        $this->evaluateWarnings($group);

        return $ev;
    }
}
