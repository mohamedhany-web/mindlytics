<?php

namespace App\Domains\Offline\Http\Controllers\Student;

use App\Domains\Offline\Models\CohortDisciplineEvent;
use App\Domains\Offline\Models\CohortWarning;
use App\Domains\Offline\Models\OfflineActivity;
use App\Domains\Offline\Models\OfflineActivitySubmission;
use App\Domains\Offline\Models\OfflineAttendance;
use App\Domains\Offline\Models\OfflineCourseEnrollment;
use App\Domains\Offline\Models\OfflineCourseGroup;
use App\Domains\Offline\Services\CohortService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;

/**
 * «التزامي وفريقي»: الطالب يشوف فريقه وقائده، مهامه (فردية/فريق)، حضوره، نقاطه وإنذاراته وسبب كل خصم.
 * مهمة الفريق: القائد بس هو اللي بيسلّم باسم الفريق، والأعضاء بيشوفوا التسليم.
 */
class StudentCohortController extends Controller
{
    public function __construct(private CohortService $cohort)
    {
    }

    private function enrollment(OfflineCourseGroup $group): OfflineCourseEnrollment
    {
        return OfflineCourseEnrollment::where('user_id', Auth::id())->where('group_id', $group->id)
            ->where('status', 'active')->firstOr(fn () => abort(404));
    }

    public function index()
    {
        $groups = OfflineCourseEnrollment::where('user_id', Auth::id())->where('status', 'active')->whereNotNull('group_id')
            ->with('group.course:id,title')->get()->pluck('group')->filter()->unique('id')->values();
        if ($groups->count() === 1) {
            return redirect()->route('student.cohort.show', $groups->first());
        }

        return view('offline::student.cohort.index', compact('groups'));
    }

    public function show(OfflineCourseGroup $group)
    {
        $enrollment = $this->enrollment($group);
        $group->loadMissing('course:id,title');
        $me = Auth::user();

        $metrics = $this->cohort->studentMetrics($group)->first(fn ($m) => (int) $m['student']->id === (int) $me->id);
        $team = $metrics['team'] ?? null;
        $team?->load(['leader:id,name', 'members:id,name']);
        $channels = $this->cohort->enrollments($group)->pluck('enrollment_channel', 'user_id');

        $tasks = $this->cohort->tasks($group)->filter(fn ($t) => $t->status === 'published' || $t->status === 'completed')
            ->map(fn ($t) => ['task' => $t, 'sub' => $this->cohort->submissionFor($t, (int) $me->id, $t->isTeamTask() ? $team : null), 'due' => $this->cohort->taskDue($t)])
            ->sortBy(fn ($row) => [($row['sub'] && in_array($row['sub']->status, ['submitted', 'graded'], true)) ? 1 : 0, optional($row['due'])->timestamp ?? PHP_INT_MAX])
            ->values();

        $sessions = $this->cohort->sessions($group);
        $marks = OfflineAttendance::whereIn('offline_group_session_id', $sessions->pluck('id'))->where('student_id', $me->id)->get()->keyBy('offline_group_session_id');
        $events = CohortDisciplineEvent::where('offline_course_group_id', $group->id)->where('student_id', $me->id)
            ->orderByDesc('occurred_at')->orderByDesc('id')->limit(40)->get();
        $warnings = CohortWarning::where('offline_course_group_id', $group->id)->where('student_id', $me->id)->whereNull('resolved_at')->orderByDesc('created_at')->get();
        $policy = $this->cohort->policy($group);
        $nextSession = $sessions->first(fn ($s) => ! $this->cohort->isHeld($s) && $s->status !== 'cancelled');

        return view('offline::student.cohort.show', compact(
            'group', 'enrollment', 'metrics', 'team', 'channels', 'tasks', 'sessions', 'marks', 'events', 'warnings', 'policy', 'nextSession'
        ));
    }

    public function task(OfflineCourseGroup $group, OfflineActivity $task)
    {
        $this->enrollment($group);
        $this->assertTask($group, $task);
        $me = Auth::user();
        $team = $this->cohort->teamOf($group)[(int) $me->id] ?? null;
        $team?->load(['leader:id,name', 'members:id,name']);
        $isTeam = $task->isTeamTask() && $team;
        $sub = $this->cohort->submissionFor($task, (int) $me->id, $isTeam ? $team : null);
        $canSubmit = $task->status === 'published' && (! $isTeam || (int) $team->leader_id === (int) $me->id)
            && (! $sub || in_array($sub->status, ['pending', 'submitted', 'returned'], true));
        $due = $this->cohort->taskDue($task);

        return view('offline::student.cohort.task', compact('group', 'task', 'team', 'isTeam', 'sub', 'canSubmit', 'due'));
    }

    public function submit(Request $request, OfflineCourseGroup $group, OfflineActivity $task)
    {
        $this->enrollment($group);
        $this->assertTask($group, $task);
        abort_unless($task->status === 'published', 404);
        $me = Auth::user();
        $team = $this->cohort->teamOf($group)[(int) $me->id] ?? null;
        $isTeam = $task->isTeamTask() && $team;
        if ($isTeam && (int) $team->leader_id !== (int) $me->id) {
            return back()->withErrors(['submission_content' => 'قائد الفريق هو اللي بيسلّم مهمة الفريق.']);
        }

        $request->validate([
            'submission_content' => 'nullable|string|max:20000',
            'attachments' => 'nullable|array|max:10',
            'attachments.*' => 'file|max:20480',
        ]);
        if (! filled($request->input('submission_content')) && ! $request->hasFile('attachments')) {
            return back()->withErrors(['submission_content' => 'اكتب إجابتك أو ارفع ملف.']);
        }

        $sub = $isTeam
            ? OfflineActivitySubmission::firstOrNew(['activity_id' => $task->id, 'team_id' => $team->id])
            : OfflineActivitySubmission::firstOrNew(['activity_id' => $task->id, 'student_id' => $me->id]);
        if ($sub->exists && $sub->status === 'graded') {
            return back()->withErrors(['submission_content' => 'المهمة اتصحّحت خلاص.']);
        }

        $files = [];
        foreach ((array) $request->file('attachments', []) as $file) {
            if ($file instanceof UploadedFile) {
                $files[] = $this->storeFile($file, $task->id);
            }
        }
        $sub->student_id = $me->id; // في مهمة الفريق: القائد اللي سلّم
        $sub->submission_content = $request->input('submission_content');
        $sub->attachments = array_merge($sub->attachments ?? [], $files);
        $sub->submitted_at = now();
        $sub->status = 'submitted';
        $sub->save();

        if ($isTeam) {
            $notifier = app(\App\Domains\Offline\Services\CohortNotifier::class);
            foreach ($team->members()->pluck('users.id') as $mid) {
                if ((int) $mid !== (int) $me->id) {
                    $notifier->inApp((int) $mid, 'فريقك سلّم «'.$task->title.'»', $me->name.' سلّم المهمة باسم '.$team->name.'.', route('student.cohort.tasks.show', [$group, $task]), 'شوف التسليم');
                }
            }
        }

        return redirect()->route('student.cohort.tasks.show', [$group, $task])
            ->with('success', $isTeam ? 'اتسلّمت المهمة باسم الفريق، وأعضاء فريقك وصلهم إشعار.' : 'اتسلّمت المهمة.');
    }

    private function assertTask(OfflineCourseGroup $group, OfflineActivity $task): void
    {
        abort_unless((int) $task->offline_course_id === (int) $group->offline_course_id
            && (! $task->group_id || (int) $task->group_id === (int) $group->id)
            && in_array($task->status, ['published', 'completed'], true), 404);
    }

    private function storeFile(UploadedFile $file, int $activityId): array
    {
        $directory = 'offline-activity-submissions/'.$activityId;
        $disk = function_exists('offline_activity_submissions_disk') ? offline_activity_submissions_disk() : 'public';
        try {
            $path = $file->store($directory, $disk);
        } catch (\Throwable $e) {
            $disk = 'public';
            $path = $file->store($directory, $disk);
        }

        return ['path' => $path, 'name' => $file->getClientOriginalName(), 'disk' => $disk];
    }
}
