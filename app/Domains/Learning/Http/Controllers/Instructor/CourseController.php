<?php

namespace App\Domains\Learning\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Domains\Learning\Models\AdvancedCourse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CourseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $instructor = Auth::user();
        
        // جلب كل الكورسات المعيّنة للمدرب (بما فيها كورسات المنح)
        $query = AdvancedCourse::where('instructor_id', $instructor->id)
            ->with(['academicYear', 'academicSubject', 'scholarshipProgram'])
            ->withCount([
                'lectures',
                'enrollments',
                'enrollments as visible_students_count' => fn ($q) => $q->where('status', 'active')->visibleToInstructor(),
            ]);

        // فلترة حسب الحالة
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // البحث
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $courses = $query->orderBy('created_at', 'desc')->paginate(15);

        // إحصائيات (تشمل كورسات المنح)
        $stats = [
            'total' => AdvancedCourse::where('instructor_id', $instructor->id)->count(),
            'active' => AdvancedCourse::where('instructor_id', $instructor->id)->where('is_active', true)->count(),
            'inactive' => AdvancedCourse::where('instructor_id', $instructor->id)->where('is_active', false)->count(),
            'total_students' => \App\Domains\Learning\Models\StudentCourseEnrollment::whereHas('course', function ($q) use ($instructor) {
                $q->where('instructor_id', $instructor->id);
            })->where('status', 'active')->visibleToInstructor()->count(),
        ];

        return view('learning::instructor.courses.index', compact('courses', 'stats'));
    }

    /**
     * ملف الكورس: تبويبات (نظرة عامة، التوصيف، الطلاب) والمنهج تبويب في صفحته.
     * المدرّب يشوف ويوصف، والبيانات الأساسية بطلب للإدارة. مفيش سعر هنا.
     */
    public function show(Request $request, $id)
    {
        $instructor = Auth::user();

        $course = AdvancedCourse::where('instructor_id', $instructor->id)
            ->with(['academicYear', 'academicSubject', 'scholarshipProgram'])
            ->findOrFail($id);

        $tab = in_array($request->query('tab'), ['overview', 'description', 'students'], true) ? $request->query('tab') : 'overview';
        $record = app(\App\Domains\Learning\Services\InstructorDeskService::class)->courseRecord($course);

        $data = compact('course', 'tab', 'record');

        if ($tab === 'overview') {
            $data['upcoming'] = \App\Domains\Learning\Models\Lecture::where('course_id', $course->id)
                ->where('scheduled_at', '>=', now()->startOfDay())
                ->orderBy('scheduled_at')->limit(6)->get(['id', 'title', 'scheduled_at', 'status', 'duration_minutes']);
            $data['assignments'] = \App\Domains\Learning\Models\Assignment::where(fn ($q) => $q->where('advanced_course_id', $course->id)->orWhere('course_id', $course->id))
                ->withCount(['submissions', 'submissions as pending_count' => fn ($q) => $q->whereNull('graded_at')])
                ->latest()->limit(6)->get();
            $data['exams'] = \App\Domains\Learning\Models\AdvancedExam::where('advanced_course_id', $course->id)
                ->withCount('questions')->latest()->limit(6)->get();
        }

        if ($tab === 'students') {
            $data['enrollments'] = \App\Domains\Learning\Models\StudentCourseEnrollment::where('advanced_course_id', $course->id)
                ->with('user:id,name,email,phone')
                ->where('status', 'active')
                ->visibleToInstructor()
                ->latest()
                ->paginate(25)->withQueryString();
            $data['groups'] = \App\Domains\Learning\Models\Group::where('course_id', $course->id)
                ->withCount('members')->latest()->get();
        }

        return view('learning::instructor.courses.show', $data);
    }
}
