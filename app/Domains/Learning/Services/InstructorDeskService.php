<?php

namespace App\Domains\Learning\Services;

use App\Domains\Learning\Models\AdvancedCourse;
use App\Domains\Learning\Models\AdvancedExam;
use App\Domains\Learning\Models\Assignment;
use App\Domains\Learning\Models\AssignmentSubmission;
use App\Domains\Learning\Models\CurriculumItem;
use App\Domains\Learning\Models\LearningPattern;
use App\Domains\Learning\Models\Lecture;
use App\Domains\Learning\Models\StudentCourseEnrollment;
use App\Domains\Scholarship\Models\ScholarshipRegistration;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

/**
 * بيانات «مكتب المدرّب» (الرئيسية وقائمة المحتوى).
 *
 * قراءة فقط: مفيش أي كتابة في الداتابيز من هنا.
 * عدد الطلاب دايماً بفلتر visibleToInstructor، والأسعار مش بتتقري خالص.
 */
class InstructorDeskService
{
    /** أنواع عناصر المنهج كما تُحفظ في curriculum_items.item_type (أسماء الكلاسات القديمة عبر MorphMap). */
    public const CONTENT_TYPES = [
        'lecture' => ['class' => Lecture::class, 'label' => 'محاضرة'],
        'assignment' => ['class' => Assignment::class, 'label' => 'واجب'],
        'exam' => ['class' => AdvancedExam::class, 'label' => 'اختبار'],
        'pattern' => ['class' => LearningPattern::class, 'label' => 'نمط تعلّم'],
    ];

    /**
     * الكورسات اللي المدرّب متعيّن عليها: صاحبها (instructor_id) + المعيّنة له من المسارات (assigned_courses).
     * نفس التعريف اللي كانت الرئيسية والقائمة الجانبية القديمة بيستخدموه.
     */
    public function teachingCourseIds(User $user): Collection
    {
        $direct = AdvancedCourse::where('instructor_id', $user->id)->pluck('id');
        $fromPaths = $user->teachingLearningPaths()->get()->flatMap(function ($path) {
            $ids = json_decode($path->pivot->assigned_courses ?? '[]', true);

            return is_array($ids) ? $ids : [];
        });

        return $direct->merge($fromPaths)->map(fn ($id) => (int) $id)->unique()->filter()->values();
    }

    public function home(User $user): array
    {
        $ids = $this->teachingCourseIds($user);

        $courses = $ids->isEmpty() ? collect() : AdvancedCourse::query()
            ->select(['id', 'title', 'instructor_id', 'is_active', 'starts_at', 'ends_at'])
            ->whereIn('id', $ids)
            ->withCount(['enrollments as visible_students_count' => fn ($q) => $q->where('status', 'active')->visibleToInstructor()])
            ->orderByDesc('is_active')
            ->orderBy('title')
            ->get();

        $nextLectures = $ids->isEmpty() ? collect() : Lecture::query()
            ->whereIn('course_id', $ids)
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')
            ->get(['id', 'course_id', 'scheduled_at'])
            ->groupBy('course_id')
            ->map(fn ($rows) => $rows->first()->scheduled_at);

        $todayLectures = $ids->isEmpty() ? collect() : Lecture::query()
            ->whereIn('course_id', $ids)
            ->whereDate('scheduled_at', today())
            ->with('course:id,title')
            ->orderBy('scheduled_at')
            ->get(['id', 'course_id', 'title', 'scheduled_at', 'duration_minutes', 'status', 'recording_url']);

        // التسليمات اللي مستنية تصحيح، مجمّعة على الواجب
        $pending = $this->pendingSubmissionsQuery($user)
            ->with('assignment:id,title,advanced_course_id')
            ->get(['id', 'assignment_id', 'submitted_at', 'created_at']);
        $pendingByAssignment = $pending->groupBy('assignment_id')->map(fn ($rows) => [
            'assignment' => $rows->first()->assignment,
            'count' => $rows->count(),
            'oldest' => $rows->map(fn ($s) => $s->submitted_at ?? $s->created_at)->filter()->min(),
        ])->sortBy('oldest')->values();
        $pendingByCourse = $pending->groupBy(fn ($s) => (int) ($s->assignment->advanced_course_id ?? 0))->map->count();

        $scholarshipPending = ScholarshipRegistration::query()
            ->where('status', ScholarshipRegistration::STATUS_REGISTERED)
            ->whereHas('program', fn ($q) => $q->where('instructor_id', $user->id))
            ->with(['user:id,name', 'program:id,name'])
            ->latest('registered_at')
            ->get(['id', 'scholarship_program_id', 'user_id', 'registered_at', 'created_at']);

        $activeStudents = $ids->isEmpty() ? 0 : StudentCourseEnrollment::query()
            ->whereIn('advanced_course_id', $ids)
            ->where('status', 'active')
            ->visibleToInstructor()
            ->distinct('user_id')
            ->count('user_id');

        return [
            'courses' => $courses,
            'nextLectures' => $nextLectures,
            'todayLectures' => $todayLectures,
            'pendingByAssignment' => $pendingByAssignment,
            'pendingByCourse' => $pendingByCourse,
            'pendingTotal' => $pending->count(),
            'scholarshipPending' => $scholarshipPending,
            'activeStudents' => $activeStudents,
        ];
    }

    /**
     * التسليمات اللي المدرّب يقدر يصحّحها ولسه مستنية: واجبات كورسات هو صاحبها
     * (نفس شرط AssignmentController@grade: advanced_course_id ?? course_id = كورس instructor_id بتاعه).
     */
    public function pendingSubmissionsQuery(User $user)
    {
        $owned = AdvancedCourse::where('instructor_id', $user->id)->pluck('id');

        return AssignmentSubmission::query()
            ->whereNull('graded_at')
            ->whereHas('assignment', function ($q) use ($owned) {
                $q->where(function ($w) use ($owned) {
                    $w->whereIn('advanced_course_id', $owned)
                        ->orWhere(fn ($x) => $x->whereNull('advanced_course_id')->whereIn('course_id', $owned));
                });
            });
    }

    public function pendingCount(User $user): int
    {
        return $this->pendingSubmissionsQuery($user)->count();
    }

    /**
     * طابور التصحيح: كل التسليمات المستنية (الأقدم الأول) + آخر اللي اتصحّح.
     */
    public function gradingQueue(User $user, ?int $assignmentId = null): array
    {
        $query = $this->pendingSubmissionsQuery($user)
            ->with(['student:id,name', 'assignment:id,title,max_score,due_date,advanced_course_id,course_id']);
        if ($assignmentId) {
            $query->where('assignment_id', $assignmentId);
        }
        $pending = $query->get()->sortBy(fn ($s) => $s->submitted_at ?? $s->created_at)->values();

        $owned = AdvancedCourse::where('instructor_id', $user->id)->pluck('id');
        $assignments = Assignment::query()
            ->where(fn ($w) => $w->whereIn('advanced_course_id', $owned)->orWhere(fn ($x) => $x->whereNull('advanced_course_id')->whereIn('course_id', $owned)))
            ->withCount(['submissions as pending_count' => fn ($q) => $q->whereNull('graded_at')])
            ->orderByDesc('pending_count')
            ->orderBy('title')
            ->get(['id', 'title', 'advanced_course_id', 'course_id'])
            ->filter(fn ($a) => $a->pending_count > 0)
            ->values();

        $recent = AssignmentSubmission::query()
            ->whereNotNull('graded_at')
            ->where('graded_by', $user->id)
            ->with(['student:id,name', 'assignment:id,title,max_score'])
            ->latest('graded_at')
            ->take(8)
            ->get();

        $courseTitles = AdvancedCourse::whereIn('id', $owned)->pluck('title', 'id');

        return compact('pending', 'assignments', 'recent', 'courseTitles');
    }

    /**
     * كل عناصر المنهج في كورسات المدرّب، بفلاتر بسيطة.
     *
     * @param  array{q?:string,course?:int|string,type?:string,state?:string}  $filters
     */
    public function content(User $user, array $filters): Collection
    {
        $ids = $this->teachingCourseIds($user);
        if ($ids->isEmpty()) {
            return collect();
        }

        $query = CurriculumItem::query()
            ->whereHas('section', fn ($q) => $q->whereIn('advanced_course_id', $ids))
            ->with(['section:id,title,advanced_course_id,visibility_scope,is_active', 'section.course:id,title', 'item']);

        if (! empty($filters['course']) && $ids->contains((int) $filters['course'])) {
            $courseId = (int) $filters['course'];
            $query->whereHas('section', fn ($q) => $q->where('advanced_course_id', $courseId));
        }

        if (! empty($filters['type']) && isset(self::CONTENT_TYPES[$filters['type']])) {
            $query->where('item_type', Relation::getMorphAlias(self::CONTENT_TYPES[$filters['type']]['class']));
        }

        $rows = $query->orderBy('course_section_id')->orderBy('order')->get()
            ->filter(fn (CurriculumItem $row) => $row->item !== null)
            ->map(function (CurriculumItem $row) {
                $type = $this->typeKey($row->item);

                return (object) [
                    'id' => $row->id,
                    'type' => $type,
                    'type_label' => self::CONTENT_TYPES[$type]['label'] ?? 'عنصر',
                    'title' => (string) ($row->item->title ?? $row->item->name ?? '—'),
                    'course_id' => (int) $row->section->advanced_course_id,
                    'course_title' => (string) ($row->section->course->title ?? '—'),
                    'section_title' => (string) $row->section->title,
                    'active' => (bool) $row->is_active && (bool) $row->section->is_active,
                    'restricted' => ($row->visibility_scope ?? 'all') !== 'all' || ($row->section->visibility_scope ?? 'all') !== 'all',
                    'item' => $row->item,
                    'updated_at' => $row->item->updated_at ?? $row->updated_at,
                ];
            });

        if (! empty($filters['q'])) {
            $needle = mb_strtolower(trim((string) $filters['q']));
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower($r->title.' '.$r->course_title.' '.$r->section_title), $needle));
        }

        if (($filters['state'] ?? '') === 'hidden') {
            $rows = $rows->filter(fn ($r) => ! $r->active);
        } elseif (($filters['state'] ?? '') === 'active') {
            $rows = $rows->filter(fn ($r) => $r->active);
        } elseif (($filters['state'] ?? '') === 'restricted') {
            $rows = $rows->filter(fn ($r) => $r->restricted);
        }

        return $rows->values();
    }

    public function typeKey($model): string
    {
        foreach (self::CONTENT_TYPES as $key => $def) {
            if ($model instanceof $def['class'] || (is_string($model) && is_a($model, $def['class'], true))) {
                return $key;
            }
        }

        return 'other';
    }

    /**
     * ملخص «ملف الكورس» اللي بيظهر فوق صفحة الكورس وصفحة المنهج: الأعداد وقايمة الجاهزية.
     * قراءة فقط، ومن غير السعر.
     */
    public function courseRecord(AdvancedCourse $course): array
    {
        $sectionIds = $course->sections()->pluck('id');
        $attached = $sectionIds->isEmpty() ? collect() : CurriculumItem::whereIn('course_section_id', $sectionIds)
            ->get(['item_type', 'item_id'])
            ->groupBy(fn ($row) => $this->typeKey(Relation::getMorphedModel($row->item_type) ?? $row->item_type))
            ->map(fn ($rows) => $rows->pluck('item_id')->map(fn ($id) => (int) $id)->all());

        $lectureIds = Lecture::where('course_id', $course->id)->pluck('id');
        $assignmentIds = Assignment::where(fn ($q) => $q->where('advanced_course_id', $course->id)->orWhere('course_id', $course->id))->pluck('id');
        $examIds = AdvancedExam::where('advanced_course_id', $course->id)->pluck('id');

        $loose = [
            'lecture' => $lectureIds->diff($attached['lecture'] ?? [])->count(),
            'assignment' => $assignmentIds->diff($attached['assignment'] ?? [])->count(),
            'exam' => $examIds->diff($attached['exam'] ?? [])->count(),
        ];

        $students = StudentCourseEnrollment::where('advanced_course_id', $course->id)
            ->where('status', 'active')->visibleToInstructor()->count();
        $pending = $assignmentIds->isEmpty() ? 0 : AssignmentSubmission::whereIn('assignment_id', $assignmentIds)->whereNull('graded_at')->count();
        $nextLecture = Lecture::where('course_id', $course->id)->where('scheduled_at', '>=', now())
            ->whereNotIn('status', ['cancelled', 'canceled'])->orderBy('scheduled_at')->first(['id', 'title', 'scheduled_at']);

        $described = filled($course->description) && filled($course->what_you_learn);
        $checks = [
            ['done' => $described, 'label' => 'التوصيف', 'hint' => $described ? 'الوصف و«هتتعلم إيه» مكتوبين' : 'اكتب وصف الكورس و«هتتعلم إيه»', 'tab' => 'description'],
            ['done' => $sectionIds->isNotEmpty(), 'label' => 'المنهج', 'hint' => $sectionIds->isNotEmpty() ? $sectionIds->count().' قسم' : 'اعمل أول قسم في المنهج', 'tab' => 'curriculum'],
            ['done' => array_sum($loose) === 0, 'label' => 'كل المحتوى جوّه المنهج', 'hint' => array_sum($loose) === 0 ? 'مفيش محتوى برّه المنهج' : array_sum($loose).' عنصر مش ظاهر للطلاب لأنه برّه المنهج', 'tab' => 'curriculum'],
            ['done' => (bool) $nextLecture, 'label' => 'محاضرة جاية', 'hint' => $nextLecture ? $nextLecture->scheduled_at->locale('ar')->translatedFormat('l j F · H:i') : 'مفيش محاضرة مجدولة', 'tab' => 'overview'],
        ];

        return [
            'sections' => $sectionIds->count(),
            'items' => $attached->flatten()->count(),
            'lectures' => $lectureIds->count(),
            'assignments' => $assignmentIds->count(),
            'exams' => $examIds->count(),
            'loose' => $loose,
            'students' => $students,
            'pending' => $pending,
            'nextLecture' => $nextLecture,
            'checks' => $checks,
            'ready' => collect($checks)->where('done', true)->count(),
            'isScholarship' => (bool) ($course->is_scholarship_only || $course->scholarship_program_id),
        ];
    }
}
