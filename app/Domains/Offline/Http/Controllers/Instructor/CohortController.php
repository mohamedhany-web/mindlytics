<?php

namespace App\Domains\Offline\Http\Controllers\Instructor;

use App\Domains\Offline\Models\CohortDisciplineEvent;
use App\Domains\Offline\Models\CohortTeam;
use App\Domains\Offline\Models\CohortWarning;
use App\Domains\Offline\Models\OfflineActivity;
use App\Domains\Offline\Models\OfflineActivitySubmission;
use App\Domains\Offline\Models\OfflineAttendance;
use App\Domains\Offline\Models\OfflineCourseGroup;
use App\Domains\Offline\Models\OfflineGroupSession;
use App\Domains\Offline\Services\CohortDisciplineService;
use App\Domains\Offline\Services\CohortService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * «الدفعات»: إدارة طلاب الجروب المختلط (أونلاين + أوفلاين) من جهة المدرّب.
 * الفرق، الحضور الإجباري، المهام الفردية ومهام الفرق، نقاط الالتزام والإنذارات، والتقارير.
 */
class CohortController extends Controller
{
    public const TABS = ['overview', 'students', 'teams', 'sessions', 'tasks', 'reports'];

    public const TASK_TYPES = [
        'project' => 'مشروع', 'presentation' => 'عرض', 'assignment' => 'تكليف تطبيقي',
        'quiz' => 'كويز', 'exam' => 'اختبار', 'other' => 'نشاط تفاعلي',
    ];

    public function __construct(private CohortService $cohort, private CohortDisciplineService $discipline)
    {
    }

    private function authorizeGroup(OfflineCourseGroup $group): void
    {
        $group->loadMissing('course:id,title,instructor_id');
        abort_unless($this->cohort->canManage(Auth::user(), $group), 403, 'الجروب ده مش تبعك');
    }

    /* ------------------------------ القائمة ------------------------------ */

    public function index()
    {
        $groups = $this->cohort->groupsFor(Auth::user());
        $rows = $groups->map(function ($g) {
            $enr = $this->cohort->enrollments($g);
            $sessions = $this->cohort->sessionsWithMarking($g);

            return [
                'group' => $g,
                'offline' => $enr->where('enrollment_channel', '!=', 'online')->count(),
                'online' => $enr->where('enrollment_channel', 'online')->count(),
                'teams' => $g->teams()->count(),
                'needs_marking' => $sessions->where('needs_marking', true)->count(),
                'next' => $sessions->first(fn ($s) => ! $s->is_held && $s->status !== 'cancelled'),
                'at_risk' => CohortWarning::where('offline_course_group_id', $g->id)->whereNull('resolved_at')->whereIn('level', ['warning', 'at_risk'])->distinct('student_id')->count('student_id'),
            ];
        });

        return view('offline::instructor.cohorts.index', compact('rows'));
    }

    /* ------------------------------ ملف الجروب ------------------------------ */

    public function show(Request $request, OfflineCourseGroup $group)
    {
        $this->authorizeGroup($group);
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'overview';

        $metrics = $this->cohort->studentMetrics($group);
        $sessions = $this->cohort->sessionsWithMarking($group);
        $teams = $group->teams()->with(['leader:id,name', 'members:id,name'])->get();
        $tasks = $this->cohort->tasks($group);
        $policy = $this->cohort->policy($group);
        $openWarnings = CohortWarning::where('offline_course_group_id', $group->id)->whereNull('resolved_at')
            ->with('student:id,name')->orderByDesc('created_at')->get()
            // أعلى إنذار مفتوح لكل طالب بس (من غير تكرار نفس الطالب 3 مرات)
            ->sortByDesc(fn ($w) => CohortWarning::LEVELS[$w->level] ?? 0)->unique('student_id')->values();
        $pendingGrading = OfflineActivitySubmission::whereIn('activity_id', $tasks->pluck('id'))
            ->where('status', 'submitted')->whereNull('graded_at')->count();

        return view('offline::instructor.cohorts.show', compact(
            'group', 'tab', 'metrics', 'sessions', 'teams', 'tasks', 'policy', 'openWarnings', 'pendingGrading'
        ) + ['taskTypes' => self::TASK_TYPES]);
    }

    /* ------------------------------ الحضور ------------------------------ */

    public function attendance(OfflineCourseGroup $group, OfflineGroupSession $session)
    {
        $this->authorizeGroup($group);
        abort_unless((int) $session->group_id === (int) $group->id, 404);

        $enrollments = $this->cohort->enrollments($group);
        $marks = OfflineAttendance::where('offline_group_session_id', $session->id)->get()->keyBy('student_id');
        $teams = $this->cohort->teamOf($group);
        $ends = $this->cohort->sessionEnd($session);

        return view('offline::instructor.cohorts.attendance', compact('group', 'session', 'enrollments', 'marks', 'teams', 'ends'));
    }

    public function saveAttendance(Request $request, OfflineCourseGroup $group, OfflineGroupSession $session)
    {
        $this->authorizeGroup($group);
        abort_unless((int) $session->group_id === (int) $group->id, 404);
        abort_if($session->status === 'cancelled', 422, 'السيشن دي ملغية');

        $validated = $request->validate([
            'status' => 'required|array|min:1',
            'status.*' => 'required|in:present,absent,late,excused',
            'note' => 'nullable|array',
            'note.*' => 'nullable|string|max:300',
        ]);

        $allowed = $this->cohort->studentIds($group)->flip();
        $date = Carbon::parse($session->session_date)->toDateString();
        DB::transaction(function () use ($validated, $allowed, $group, $session, $date) {
            foreach ($validated['status'] as $studentId => $status) {
                if (! isset($allowed[(int) $studentId])) {
                    continue;
                }
                OfflineAttendance::updateOrCreate(
                    ['student_id' => (int) $studentId, 'offline_course_id' => $group->offline_course_id, 'offline_group_session_id' => $session->id],
                    [
                        'group_id' => $group->id, 'attendance_date' => $date, 'attendance_time' => now()->format('H:i:s'),
                        'status' => $status, 'notes' => $validated['note'][$studentId] ?? null, 'marked_by' => Auth::id(),
                    ]
                );
            }
        });

        $result = $this->discipline->sync($group);
        $absent = collect($validated['status'])->filter(fn ($s) => $s === 'absent')->count();

        return redirect()->route('instructor.cohorts.show', [$group, 'tab' => 'sessions'])
            ->with('success', 'اتسجّل الحضور.'.($absent ? " {$absent} غياب، والطلاب وصلهم إشعار." : '').($result['warnings'] ? " واتعمل {$result['warnings']} إنذار جديد." : ''));
    }

    /* ------------------------------ الفرق ------------------------------ */

    public function storeTeam(Request $request, OfflineCourseGroup $group)
    {
        $this->authorizeGroup($group);
        $data = $request->validate(['name' => 'required|string|max:120']);
        $this->cohort->createTeam($group, $data['name'], Auth::user());

        return back()->with('success', 'اتعمل الفريق.');
    }

    public function autoTeams(Request $request, OfflineCourseGroup $group)
    {
        $this->authorizeGroup($group);
        $data = $request->validate(['count' => 'required|integer|min:1|max:30']);
        $this->cohort->autoSplit($group, (int) $data['count'], Auth::user());

        return redirect()->route('instructor.cohorts.show', [$group, 'tab' => 'teams'])->with('success', 'اتقسّم الطلاب على '.$data['count'].' فرق. اختار قائد لكل فريق.');
    }

    public function assignTeams(Request $request, OfflineCourseGroup $group)
    {
        $this->authorizeGroup($group);
        $data = $request->validate(['team' => 'required|array', 'team.*' => 'nullable|integer']);
        $this->cohort->assignMembers($group, $data['team']);

        return redirect()->route('instructor.cohorts.show', [$group, 'tab' => 'teams'])->with('success', 'اتحفظ توزيع الفرق.');
    }

    public function updateTeam(Request $request, OfflineCourseGroup $group, CohortTeam $team)
    {
        $this->authorizeGroup($group);
        abort_unless((int) $team->offline_course_group_id === (int) $group->id, 404);
        $data = $request->validate(['name' => 'required|string|max:120', 'leader_id' => 'nullable|integer']);
        $leader = $data['leader_id'] ?? null;
        if ($leader && ! $team->members()->where('users.id', $leader)->exists()) {
            return back()->withErrors(['leader_id' => 'القائد لازم يكون من أعضاء الفريق.']);
        }
        $team->update(['name' => $data['name'], 'leader_id' => $leader]);

        return redirect()->route('instructor.cohorts.show', [$group, 'tab' => 'teams'])->with('success', 'اتحفظ الفريق.');
    }

    public function destroyTeam(OfflineCourseGroup $group, CohortTeam $team)
    {
        $this->authorizeGroup($group);
        abort_unless((int) $team->offline_course_group_id === (int) $group->id, 404);
        if (OfflineActivitySubmission::where('team_id', $team->id)->exists()) {
            return back()->withErrors(['team' => 'الفريق ده سلّم مهام، مينفعش يتمسح. انقل أعضاءه لفرق تانية بدل كده.']);
        }
        $team->delete();

        return redirect()->route('instructor.cohorts.show', [$group, 'tab' => 'teams'])->with('success', 'اتمسح الفريق، وأعضاؤه بقوا من غير فريق.');
    }

    /* ------------------------------ المهام ------------------------------ */

    public function createTask(Request $request, OfflineCourseGroup $group)
    {
        $this->authorizeGroup($group);
        $mode = $request->query('mode') === 'team' ? 'team' : 'individual';
        $teamsCount = $group->teams()->count();

        return view('offline::instructor.cohorts.task-create', ['group' => $group, 'mode' => $mode, 'teamsCount' => $teamsCount, 'taskTypes' => self::TASK_TYPES]);
    }

    public function storeTask(Request $request, OfflineCourseGroup $group)
    {
        $this->authorizeGroup($group);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:20000',
            'instructions' => 'nullable|string|max:20000',
            'mode' => 'required|in:individual,team',
            'type' => 'required|in:'.implode(',', array_keys(self::TASK_TYPES)),
            'due_date' => 'required|date|after_or_equal:today',
            'max_score' => 'required|integer|min:1|max:1000',
            'status' => 'required|in:draft,published',
        ]);
        if ($data['mode'] === 'team' && ! $group->teams()->exists()) {
            return back()->withInput()->withErrors(['mode' => 'اعمل الفرق الأول قبل ما تنزّل مهمة فريق.']);
        }

        $task = OfflineActivity::create([
            'offline_course_id' => $group->offline_course_id,
            'group_id' => $group->id,
            'instructor_id' => Auth::id(),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'type' => $data['type'],
            'mode' => $data['mode'] === 'team' ? 'team' : null,
            'due_date' => $data['due_date'],
            'max_score' => $data['max_score'],
            'status' => $data['status'],
            'is_active' => true,
        ]);

        if ($task->status === 'published') {
            $notifier = app(\App\Domains\Offline\Services\CohortNotifier::class);
            $teams = $this->cohort->teamOf($group);
            foreach ($this->cohort->enrollments($group) as $e) {
                $team = $teams[(int) $e->user_id] ?? null;
                $line = $task->isTeamTask() && $team
                    ? 'مهمة فريق جديدة لـ «'.$team->name.'»'.((int) $team->leader_id === (int) $e->user_id ? ' — إنت القائد وهتسلّم باسم الفريق' : '')
                    : 'مهمة جديدة';
                $notifier->inApp((int) $e->user_id, $line.': '.$task->title, 'آخر ميعاد '.Carbon::parse($task->due_date)->format('Y-m-d').' — '.optional($group->course)->title,
                    $notifier->studentUrl($group), 'افتح المهمة', 'normal', ['cohort_group_id' => $group->id, 'activity_id' => $task->id]);
            }
        }

        return redirect()->route('instructor.cohorts.tasks.show', [$group, $task])
            ->with('success', $task->status === 'published' ? 'اتنزّلت المهمة ووصل إشعار للطلاب.' : 'اتحفظت المهمة كمسودة. الطلاب مش شايفينها.');
    }

    public function showTask(OfflineCourseGroup $group, OfflineActivity $task)
    {
        $this->authorizeGroup($group);
        $this->assertTaskInGroup($group, $task);

        $subs = OfflineActivitySubmission::where('activity_id', $task->id)->with(['student:id,name', 'team'])->get();
        $teamsMap = $this->cohort->teamOf($group);
        $rows = collect();
        if ($task->isTeamTask()) {
            foreach ($group->teams()->with(['leader:id,name', 'members:id,name'])->get() as $team) {
                $rows->push(['team' => $team, 'sub' => $subs->firstWhere('team_id', $team->id)]);
            }
            // طلاب من غير فريق بيسلّموا لوحدهم
            foreach ($this->cohort->enrollments($group) as $e) {
                if (! isset($teamsMap[(int) $e->user_id])) {
                    $rows->push(['student' => $e->student, 'sub' => $subs->first(fn ($s) => (int) $s->student_id === (int) $e->user_id && ! $s->team_id)]);
                }
            }
        } else {
            foreach ($this->cohort->enrollments($group) as $e) {
                $rows->push(['student' => $e->student, 'channel' => $e->enrollment_channel, 'sub' => $subs->first(fn ($s) => (int) $s->student_id === (int) $e->user_id)]);
            }
        }
        $due = $this->cohort->taskDue($task);

        return view('offline::instructor.cohorts.task-show', ['group' => $group, 'task' => $task, 'rows' => $rows, 'due' => $due, 'taskTypes' => self::TASK_TYPES]);
    }

    public function gradeTask(Request $request, OfflineCourseGroup $group, OfflineActivity $task, OfflineActivitySubmission $submission)
    {
        $this->authorizeGroup($group);
        $this->assertTaskInGroup($group, $task);
        abort_unless((int) $submission->activity_id === (int) $task->id, 404);

        $data = $request->validate([
            'score' => 'nullable|numeric|min:0|max:'.(int) $task->max_score,
            'feedback' => 'nullable|string|max:5000',
            'status' => 'required|in:graded,returned',
            'excluded' => 'nullable|array',
            'excluded.*' => 'integer',
        ]);
        if ($data['status'] === 'graded' && ! isset($data['score'])) {
            return back()->withErrors(['score' => 'اكتب الدرجة.']);
        }

        $memberScores = null;
        if ($submission->team_id) {
            $memberIds = DB::table('cohort_team_members')->where('cohort_team_id', $submission->team_id)->pluck('user_id')->map(fn ($id) => (int) $id);
            $memberScores = [];
            foreach ($memberIds as $mid) {
                $memberScores[$mid] = ['excluded' => in_array($mid, array_map('intval', $data['excluded'] ?? []), true)];
            }
        }

        $submission->update([
            'score' => $data['status'] === 'graded' ? $data['score'] : $submission->score,
            'feedback' => $data['feedback'] ?? null,
            'status' => $data['status'],
            'graded_by' => Auth::id(),
            'graded_at' => now(),
            'member_scores' => $memberScores,
        ]);
        $this->discipline->sync($group);

        return redirect()->route('instructor.cohorts.tasks.show', [$group, $task])
            ->with('success', $data['status'] === 'graded' ? 'اتحفظت الدرجة.' : 'اترجع التسليم للتعديل.');
    }

    private function assertTaskInGroup(OfflineCourseGroup $group, OfflineActivity $task): void
    {
        abort_unless((int) $task->offline_course_id === (int) $group->offline_course_id
            && (! $task->group_id || (int) $task->group_id === (int) $group->id), 404);
    }

    /* ------------------------------ الطالب ------------------------------ */

    public function student(OfflineCourseGroup $group, User $student)
    {
        $this->authorizeGroup($group);
        $m = $this->cohort->studentMetrics($group)->first(fn ($row) => (int) $row['student']->id === (int) $student->id);
        abort_unless($m, 404);

        $sessions = $this->cohort->sessions($group);
        $marks = OfflineAttendance::whereIn('offline_group_session_id', $sessions->pluck('id'))->where('student_id', $student->id)->get()->keyBy('offline_group_session_id');
        $events = CohortDisciplineEvent::where('offline_course_group_id', $group->id)->where('student_id', $student->id)
            ->with('creator:id,name')->orderByDesc('occurred_at')->orderByDesc('id')->get();
        $warnings = CohortWarning::where('offline_course_group_id', $group->id)->where('student_id', $student->id)->orderByDesc('created_at')->get();
        $team = $m['team'];
        $tasks = $this->cohort->tasks($group)->filter(fn ($t) => $t->status !== 'draft')->map(function ($t) use ($student, $team) {
            $sub = $this->cohort->submissionFor($t, (int) $student->id, $team);

            return ['task' => $t, 'sub' => $sub, 'due' => $this->cohort->taskDue($t)];
        });
        $policy = $this->cohort->policy($group);

        return view('offline::instructor.cohorts.student', compact('group', 'student', 'm', 'sessions', 'marks', 'events', 'warnings', 'tasks', 'policy'));
    }

    public function adjust(Request $request, OfflineCourseGroup $group, User $student)
    {
        $this->authorizeGroup($group);
        abort_unless($this->cohort->studentIds($group)->contains((int) $student->id), 404);
        $data = $request->validate(['points' => 'required|integer|between:-50,50|not_in:0', 'note' => 'required|string|min:3|max:300']);
        $this->discipline->adjust($group, (int) $student->id, (int) $data['points'], $data['note'], Auth::user());

        return back()->with('success', ((int) $data['points'] > 0 ? 'اتضافت مكافأة ' : 'اتسجّل خصم ').abs((int) $data['points']).' نقطة، ووصل للطالب إشعار.');
    }

    public function resolveWarning(Request $request, OfflineCourseGroup $group, CohortWarning $warning)
    {
        $this->authorizeGroup($group);
        abort_unless((int) $warning->offline_course_group_id === (int) $group->id, 404);
        $data = $request->validate(['resolution' => 'required|in:'.implode(',', array_keys(CohortWarning::RESOLUTIONS)), 'note' => 'nullable|string|max:500']);
        if ($data['resolution'] === 'certificate_hold' && ! in_array(Auth::user()->role, ['admin', 'super_admin'], true)) {
            return back()->withErrors(['resolution' => 'إيقاف الشهادة قرار الإدارة.']);
        }
        $warning->update(['resolved_at' => now(), 'resolved_by' => Auth::id(), 'resolution' => $data['resolution'], 'resolution_note' => $data['note'] ?? null]);

        return back()->with('success', 'اتقفل الإنذار: '.CohortWarning::RESOLUTIONS[$data['resolution']].'.');
    }

    /* ------------------------------ التقرير ------------------------------ */

    public function export(OfflineCourseGroup $group)
    {
        $this->authorizeGroup($group);

        return app(\App\Domains\Offline\Services\CohortReportExporter::class)->download($group);
    }
}
