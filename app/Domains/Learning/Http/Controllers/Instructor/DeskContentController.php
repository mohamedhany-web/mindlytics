<?php

namespace App\Domains\Learning\Http\Controllers\Instructor;

use App\Domains\Learning\Models\AdvancedCourse;
use App\Domains\Learning\Services\InstructorDeskService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

/**
 * قائمة «المحتوى»: كل عناصر المنهج في كورسات المدرّب، بفلاتر. عرض فقط.
 */
class DeskContentController extends Controller
{
    public function index(Request $request, InstructorDeskService $desk)
    {
        $user = Auth::user();
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'course' => $request->query('course'),
            'type' => (string) $request->query('type', ''),
            'state' => (string) $request->query('state', ''),
        ];

        // عدد كل نوع (بنفس باقي الفلاتر) عشان تبويبات الأنواع
        $allTypes = $desk->content($user, array_merge($filters, ['type' => '']));
        $typeCounts = $allTypes->countBy('type');
        $rows = $filters['type'] !== '' && isset(InstructorDeskService::CONTENT_TYPES[$filters['type']])
            ? $allTypes->where('type', $filters['type'])->values()
            : $allTypes;
        $perPage = 50;
        $page = max(1, (int) $request->query('page', 1));
        $items = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $ids = $desk->teachingCourseIds($user);
        $courses = $ids->isEmpty() ? collect() : AdvancedCourse::whereIn('id', $ids)->orderBy('title')->get(['id', 'title']);
        $types = InstructorDeskService::CONTENT_TYPES;

        $allCount = $allTypes->count();

        return view('learning::instructor.content.index', compact('items', 'filters', 'courses', 'types', 'typeCounts', 'allCount'));
    }
}
