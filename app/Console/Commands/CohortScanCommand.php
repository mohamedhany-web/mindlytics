<?php

namespace App\Console\Commands;

use App\Domains\Offline\Models\OfflineActivitySubmission;
use App\Domains\Offline\Models\OfflineCourseGroup;
use App\Domains\Offline\Services\CohortDisciplineService;
use App\Domains\Offline\Services\CohortNotifier;
use App\Domains\Offline\Services\CohortService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * فحص كل ساعة لجروبات الدفعات النشطة:
 * - يحدّث نقاط الالتزام والإنذارات (المهام اللي ميعادها عدّى).
 * - يفكّر المدرّب بالسيشنات اللي خلصت من غير تسجيل حضور، ويبلّغ الإدارة لو عدّى الوقت المسموح.
 * - يفكّر الطلاب بالمهام اللي ميعادها النهارده ولسه ماتسلّمتش.
 * كل تذكير بيتبعت مرة واحدة (cohort_alerts_sent).
 */
class CohortScanCommand extends Command
{
    protected $signature = 'cohort:scan {--group= : جروب واحد بس}';

    protected $description = 'Sync cohort discipline points/warnings and send attendance and deadline reminders';

    public function handle(CohortService $cohort, CohortDisciplineService $discipline, CohortNotifier $notifier): int
    {
        $groups = OfflineCourseGroup::query()->with('course:id,title,instructor_id')
            ->when($this->option('group'), fn ($q, $id) => $q->whereKey($id), fn ($q) => $q->where('status', 'active'))
            ->get();

        $escalateAfter = (int) config('cohort.attendance_escalate_hours', 24);
        $totals = ['groups' => 0, 'events' => 0, 'warnings' => 0, 'reminders' => 0];

        foreach ($groups as $group) {
            try {
                $students = $cohort->enrollments($group);
                if ($students->isEmpty()) {
                    continue;
                }
                $totals['groups']++;
                $r = $discipline->sync($group);
                $totals['events'] += $r['created'];
                $totals['warnings'] += $r['warnings'];

                // السيشنات اللي خلصت في آخر 7 أيام ومحدش سجّل حضورها
                $instructorId = (int) ($group->instructor_id ?: optional($group->course)->instructor_id);
                foreach ($cohort->sessionsWithMarking($group) as $s) {
                    if (! $s->needs_marking || $s->ends_at->lt(now()->subDays(7))) {
                        continue;
                    }
                    $date = Carbon::parse($s->session_date)->format('Y-m-d');
                    $url = route('instructor.cohorts.attendance', [$group, $s]);
                    if ($instructorId && $notifier->once("att-missing:{$s->id}", fn () => $notifier->inApp($instructorId,
                        'سجّل حضور سيشن '.$date, "سيشن {$group->name} ({$date}) خلصت ولسه الحضور ماتسجّلش.", $url, 'سجّل الحضور', 'high', ['cohort_group_id' => $group->id, 'session_id' => $s->id], 'instructor'))) {
                        $totals['reminders']++;
                    }
                    if ($s->ends_at->lt(now()->subHours($escalateAfter))) {
                        $notifier->once("att-escalate:{$s->id}", function () use ($notifier, $group, $s, $date) {
                            foreach ($notifier->admins() as $admin) {
                                $notifier->inApp($admin->id, 'حضور ماتسجّلش: '.$group->name,
                                    "سيشن {$date} في {$group->name} (".optional($group->course)->title.') عدّى عليها أكتر من '.config('cohort.attendance_escalate_hours').' ساعة من غير تسجيل حضور.',
                                    route('admin.cohorts.index'), 'مراجعة', 'high', ['cohort_group_id' => $group->id, 'session_id' => $s->id], 'admin');
                            }
                        });
                    }
                }

                // المهام اللي ميعادها النهارده ولسه ماتسلّمتش
                $teams = $cohort->teamOf($group);
                foreach ($cohort->tasks($group) as $task) {
                    if ($task->status !== 'published' || ! $task->due_date || ! Carbon::parse($task->due_date)->isToday()) {
                        continue;
                    }
                    foreach ($students as $e) {
                        $sid = (int) $e->user_id;
                        $team = $teams[$sid] ?? null;
                        $sub = $cohort->submissionFor($task, $sid, $team);
                        if ($sub && in_array($sub->status, ['submitted', 'graded'], true)) {
                            continue;
                        }
                        $isTeam = $task->isTeamTask() && $team;
                        $text = $isTeam
                            ? "مهمة الفريق «{$task->title}» آخر ميعادها النهارده. ".((int) $team->leader_id === $sid ? 'إنت القائد، سلّمها باسم الفريق.' : 'اتابع مع قائد فريقك.')
                            : "المهمة «{$task->title}» آخر ميعادها النهارده ولسه ماسلّمتهاش.";
                        $sent = $notifier->once("task-due:{$task->id}:{$sid}", function () use ($notifier, $e, $group, $task, $text) {
                            $notifier->inApp((int) $e->user_id, 'آخر يوم: '.$task->title, $text, $notifier->studentUrl($group), 'افتح المهمة', 'normal', ['cohort_group_id' => $group->id, 'activity_id' => $task->id]);
                            $notifier->whatsapp($e->student, "مرحباً {$e->student->name}، {$text}");
                        });
                        if ($sent) {
                            $totals['reminders']++;
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::error('cohort:scan failed for group', ['group_id' => $group->id, 'error' => $e->getMessage()]);
                $this->warn("group {$group->id}: {$e->getMessage()}");
            }
        }

        $this->info(json_encode($totals));

        return self::SUCCESS;
    }
}
