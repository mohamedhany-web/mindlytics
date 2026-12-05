<?php

namespace App\Domains\Learning\Http\Controllers\Instructor;

use App\Domains\Learning\Models\AdvancedCourse;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * توصيف الكورس من المدرّب.
 *
 * المدرّب يكتب الوصف والمحتوى التعريفي فقط. البيانات الأساسية (الاسم، السعر، التفعيل، المدرّب، المواعيد)
 * مش هنا خالص: تتغيّر من الإدارة، والمدرّب يبعت طلب من نفس صفحة الكورس.
 */
class CourseDescriptionController extends Controller
{
    /** الحقول الوحيدة اللي المدرّب يقدر يكتبها */
    public const FIELDS = [
        'hook', 'description', 'objectives', 'what_you_learn', 'requirements',
        'prerequisites', 'suitable_for', 'instructor_info',
    ];

    public function update(Request $request, AdvancedCourse $course)
    {
        if ((int) $course->instructor_id !== (int) Auth::id()) {
            abort(403, 'غير مسموح لك بالوصول لهذا الكورس');
        }

        $validated = $request->validate([
            'hook' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:20000',
            'objectives' => 'nullable|string|max:20000',
            'what_you_learn' => 'nullable|string|max:20000',
            'requirements' => 'nullable|string|max:20000',
            'prerequisites' => 'nullable|string|max:20000',
            'suitable_for' => 'nullable|string|max:20000',
            'instructor_info' => 'nullable|string|max:20000',
            'skills' => 'nullable|array|max:30',
            'skills.*' => 'nullable|string|max:100',
            'skills_text' => 'nullable|string|max:3000',
        ]);

        $data = array_intersect_key($validated, array_flip(self::FIELDS));
        if ($request->has('skills_text')) {
            // من الفورم: مهارة في كل سطر أو مفصولة بفاصلة
            $data['skills'] = $this->cleanSkills(preg_split('/[\r\n,،]+/u', (string) $request->input('skills_text', '')));
        } elseif ($request->has('skills')) {
            $data['skills'] = $this->cleanSkills((array) $request->input('skills', []));
        }

        // forceFill على حقول محددة بالاسم بس، فمفيش أي حقل تاني يقدر يتسرّب
        $course->forceFill($data)->save();

        return redirect()
            ->route('instructor.courses.show', ['course' => $course->id, 'tab' => 'description'])
            ->with('success', 'اتحفظ توصيف الكورس.');
    }

    private function cleanSkills(array $skills): array
    {
        $out = array_values(array_unique(array_filter(array_map(fn ($s) => mb_substr(trim((string) $s), 0, 100), $skills), 'strlen')));

        return array_slice($out, 0, 30);
    }
}
