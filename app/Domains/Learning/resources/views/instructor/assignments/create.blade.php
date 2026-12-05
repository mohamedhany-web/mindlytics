@extends('layouts.instructor-desk')

@section('title', __('instructor.create_assignment') . ' - Mindlytics')

@push('styles')
<style>
    .form-card { background: #fff; border: 1px solid rgb(226 232 240); border-radius: 1rem; transition: box-shadow 0.2s; }
    .form-card:focus-within { box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
</style>
@endpush

@section('content')
<div class="dk-fp">
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    @php $dkCourse = collect($courses)->firstWhere('id', (int) old('advanced_course_id', request('advanced_course_id'))); @endphp
    @include('learning::instructor.partials.form-head', [
        'kind' => 'assignment', 'title' => 'واجب جديد', 'course' => $dkCourse,
        'sub' => request('group_id') ? 'الواجب ده لمجموعة محددة.' : 'المطلوب من الطالب، والدرجة، وآخر ميعاد للتسليم.',
        'back' => $dkCourse ? route('instructor.courses.show', $dkCourse) : route('instructor.assignments.index'),
        'after' => 'لو حفظته «منشور» الطلاب هيوصلهم إشعار على طول. احفظه مسودة لو لسه بتجهّزه.',
    ])

    <!-- بطاقة النموذج -->
    <div class="form-card shadow-sm p-6 sm:p-8">
        @include('learning::instructor.assignments.create-form', ['courses' => $courses, 'courseGroups' => $courseGroups ?? collect()])
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const courseSelect = document.getElementById('advanced_course_id');
    if (!courseSelect) return;

    const newCourseSelect = courseSelect.cloneNode(true);
    courseSelect.parentNode.replaceChild(newCourseSelect, courseSelect);

    function updateGroupOptions(courseId) {
        const groupSelect = document.getElementById('group_id');
        if (!groupSelect) return;
        const opts = groupSelect.querySelectorAll('.group-option');
        opts.forEach(function(o) {
            o.style.display = (o.getAttribute('data-course-id') === courseId) ? '' : 'none';
            o.disabled = (o.getAttribute('data-course-id') !== courseId);
        });
        if (!courseId) groupSelect.value = '';
        else {
            const sel = groupSelect.querySelector('.group-option[value="' + groupSelect.value + '"]');
            if (sel && sel.getAttribute('data-course-id') !== courseId) groupSelect.value = '';
        }
    }

    newCourseSelect.addEventListener('change', function() {
        const courseId = this.value;
        updateGroupOptions(courseId);
        const lessonSelect = document.getElementById('lesson_id');
        if (!lessonSelect) return;

        while (lessonSelect.children.length > 1) lessonSelect.removeChild(lessonSelect.lastChild);
        if (!courseId) return;

        const loadingOption = document.createElement('option');
        loadingOption.value = '';
        loadingOption.textContent = @json(__('instructor.loading_text'));
        loadingOption.disabled = true;
        lessonSelect.appendChild(loadingOption);
        lessonSelect.disabled = true;

        fetch('/instructor/api/courses/' + courseId + '/lessons-list', {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
            .then(function(r) { return r.ok ? r.json() : Promise.reject(); })
            .then(function(data) {
                loadingOption.remove();
                var lessons = Array.isArray(data) ? data : (data.lessons || []);
                if (lessons.length > 0) {
                    lessons.forEach(function(lesson) {
                        var opt = document.createElement('option');
                        opt.value = lesson.id;
                        opt.textContent = lesson.title || 'درس ' + (lesson.order || '');
                        lessonSelect.appendChild(opt);
                    });
                } else {
                    var noOpt = document.createElement('option');
                    noOpt.value = '';
                    noOpt.textContent = @json(__('instructor.no_lessons_in_course'));
                    noOpt.disabled = true;
                    lessonSelect.appendChild(noOpt);
                }
                lessonSelect.disabled = false;
            })
            .catch(function() {
                loadingOption.remove();
                var errOpt = document.createElement('option');
                errOpt.value = '';
                errOpt.textContent = @json(__('instructor.error_occurred'));
                errOpt.disabled = true;
                lessonSelect.appendChild(errOpt);
                lessonSelect.disabled = false;
            });
    });

    updateGroupOptions(newCourseSelect.value);
});
</script>
</div>{{-- /dk-fp --}}
@endsection
