<?php

namespace App\Domains\Learning\Http\Controllers\Instructor;

use App\Domains\Learning\Services\InstructorDeskService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * طابور التصحيح: كل التسليمات المستنية في صفحة واحدة.
 * عرض فقط؛ حفظ الدرجة بيروح لنفس الراوت الموجود instructor.assignments.grade.
 */
class DeskGradingController extends Controller
{
    public function index(Request $request, InstructorDeskService $desk)
    {
        $assignmentId = $request->integer('assignment') ?: null;
        $data = $desk->gradingQueue(Auth::user(), $assignmentId);
        $data['assignmentId'] = $assignmentId;

        return view('learning::instructor.grading.index', $data);
    }
}
