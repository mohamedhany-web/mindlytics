<?php

namespace App\Domains\Offline\Http\Controllers\Admin;

use App\Domains\Offline\Models\CohortWarning;
use App\Domains\Offline\Models\OfflineCourseGroup;
use App\Domains\Offline\Services\CohortReportExporter;
use App\Domains\Offline\Services\CohortService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * متابعة الإدارة لالتزام الدفعات: مين مش بيسجّل حضور، مين في خطر، وقرار الشهادة.
 */
class AdminCohortController extends Controller
{
    public function __construct(private CohortService $cohort)
    {
    }

    public function index(Request $request)
    {
        $groups = OfflineCourseGroup::with(['course:id,title,instructor_id', 'instructor:id,name'])
            ->where('status', 'active')->orderBy('name')->get();

        $rows = $groups->map(function ($g) {
            $sessions = $this->cohort->sessionsWithMarking($g);
            $held = $sessions->where('is_held', true);

            return [
                'group' => $g,
                'students' => $this->cohort->enrollments($g)->count(),
                'held' => $held->count(),
                'missing' => $held->where('needs_marking', true)->count(),
                'oldest_missing' => $held->where('needs_marking', true)->sortBy('ends_at')->first(),
            ];
        })->filter(fn ($r) => $r['students'] > 0)->values();

        $warnings = CohortWarning::whereNull('resolved_at')->whereIn('level', ['warning', 'at_risk'])
            ->with(['student:id,name,phone', 'group.course:id,title'])
            ->orderByRaw("FIELD(level, 'at_risk', 'warning')")->orderByDesc('created_at')->limit(200)->get();
        $resolved = CohortWarning::whereNotNull('resolved_at')->with(['student:id,name', 'group:id,name'])->latest('resolved_at')->limit(15)->get();

        return view('offline::admin.cohorts.index', compact('rows', 'warnings', 'resolved'));
    }

    public function resolve(Request $request, CohortWarning $warning)
    {
        $data = $request->validate(['resolution' => 'required|in:'.implode(',', array_keys(CohortWarning::RESOLUTIONS)), 'note' => 'nullable|string|max:500']);
        $warning->update(['resolved_at' => now(), 'resolved_by' => Auth::id(), 'resolution' => $data['resolution'], 'resolution_note' => $data['note'] ?? null]);

        return back()->with('success', 'اتسجّل القرار: '.CohortWarning::RESOLUTIONS[$data['resolution']].'.');
    }

    public function export(OfflineCourseGroup $group, CohortReportExporter $exporter)
    {
        return $exporter->download($group);
    }
}
