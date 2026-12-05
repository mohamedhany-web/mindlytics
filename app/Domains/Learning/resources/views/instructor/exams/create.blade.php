@extends('layouts.instructor-desk')

@section('title', __('instructor.create_exam_new') . ' - Mindlytics')

@section('content')
<div class="dk-fp">
@php
    $isOfflineMode = old('course_type', request('course_type')) === 'offline';
    $selectedOffline = $isOfflineMode && !empty($offlineCourses) ? $offlineCourses->firstWhere('id', old('offline_course_id', request('offline_course_id'))) : null;
    $selectedOfflineTitle = $selectedOffline ? $selectedOffline->title : null;
@endphp
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    @php $dkCourse = $isOfflineMode ? null : $courses->firstWhere('id', (int) old('advanced_course_id', request('advanced_course_id'))); @endphp
    @include('learning::instructor.partials.form-head', [
        'kind' => 'exam', 'title' => $isOfflineMode ? __('instructor.create_exam_offline') : 'اختبار جديد', 'course' => $dkCourse,
        'sub' => $isOfflineMode && $selectedOfflineTitle ? __('instructor.course_label_short').': '.$selectedOfflineTitle : 'بيانات الاختبار الأول، وبعد الحفظ هتضيف الأسئلة.',
        'back' => $dkCourse ? route('instructor.courses.show', $dkCourse) : route('instructor.exams.index'),
        'after' => 'الاختبار بيوصل للطلاب من المنهج: بعد الحفظ ضيف أسئلته وحطّه في قسم.',
    ])

    <!-- بطاقة النموذج -->
    <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
        <form action="{{ route('instructor.exams.store') }}" method="POST">
            @csrf
            <div class="p-6 sm:p-8 space-y-8">
                <!-- معلومات الاختبار -->
                <div class="space-y-6">
                    <h2 class="text-lg font-bold text-slate-800 border-b border-slate-200 pb-2">{{ __('instructor.exam_info') }}</h2>
                    <div>
                        <label for="title" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.title') }} <span class="text-red-500">*</span></label>
                        <input type="text" name="title" id="title" value="{{ old('title') }}" required
                               class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800"
                               placeholder="{{ __('instructor.exam_title_placeholder') }}">
                        @error('title')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">{{ __('instructor.course_type') }} <span class="text-red-500">*</span></label>
                        <div class="flex flex-wrap gap-4">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="course_type" value="online" {{ !$isOfflineMode ? 'checked' : '' }} class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                                <span>{{ __('instructor.online_course') }}</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="course_type" value="offline" {{ $isOfflineMode ? 'checked' : '' }} class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                                <span>{{ __('instructor.offline_course') }}</span>
                            </label>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div id="online-course-wrap" class="{{ $isOfflineMode ? 'hidden' : '' }}">
                            <label for="advanced_course_id" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.online_course') }} <span class="text-red-500">*</span></label>
                            <select name="advanced_course_id" id="advanced_course_id" onchange="loadLessons()"
                                    class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800">
                                <option value="">{{ __('instructor.choose_course') }}</option>
                                @foreach($courses as $course)
                                    <option value="{{ $course->id }}" {{ old('advanced_course_id', request('advanced_course_id')) == $course->id ? 'selected' : '' }}>{{ $course->title }}</option>
                                @endforeach
                            </select>
                            @error('advanced_course_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div id="offline-course-wrap" class="{{ $isOfflineMode ? '' : 'hidden' }}">
                            <label for="offline_course_id" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.offline_course') }} <span class="text-red-500">*</span></label>
                            <select name="offline_course_id" id="offline_course_id"
                                    class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-violet-500/20 focus:border-violet-500 text-slate-800">
                                <option value="">{{ __('instructor.choose_offline_course') }}</option>
                                @foreach($offlineCourses ?? [] as $oc)
                                    <option value="{{ $oc->id }}" {{ old('offline_course_id', request('offline_course_id')) == $oc->id ? 'selected' : '' }}>{{ $oc->title }}</option>
                                @endforeach
                            </select>
                            @error('offline_course_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div id="lesson-wrap" class="{{ $isOfflineMode ? 'hidden' : '' }}">
                            <label for="course_lesson_id" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.lesson_optional') }}</label>
                            <select name="course_lesson_id" id="course_lesson_id"
                                    class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800">
                                <option value="">{{ __('instructor.general_exam') }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="description" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.description') }}</label>
                        <textarea name="description" id="description" rows="3" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800" placeholder="{{ __('instructor.description_placeholder') }}">{{ old('description') }}</textarea>
                    </div>
                    <div>
                        <label for="instructions" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.exam_instructions') }}</label>
                        <textarea name="instructions" id="instructions" rows="4" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800" placeholder="{{ __('instructor.instructions_placeholder') }}">{{ old('instructions') }}</textarea>
                    </div>
                </div>

                <!-- التوقيت والدرجات -->
                <div class="space-y-6 pt-6 border-t border-slate-200">
                    <h2 class="text-lg font-bold text-slate-800 border-b border-slate-200 pb-2">{{ __('instructor.time_and_marks') }}</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                        <div>
                            <label for="duration_minutes" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.duration_minutes') }} ({{ __('instructor.minute_unit') }}) <span class="text-red-500">*</span></label>
                            <input type="number" name="duration_minutes" id="duration_minutes" value="{{ old('duration_minutes', 60) }}" min="5" max="480" required
                                   class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800">
                        </div>
                        <div>
                            <label for="total_marks" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.total_marks') }} <span class="text-red-500">*</span></label>
                            <input type="number" name="total_marks" id="total_marks" value="{{ old('total_marks', 100) }}" min="1" required
                                   class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800">
                        </div>
                        <div>
                            <label for="passing_marks" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.passing_marks') }} <span class="text-red-500">*</span></label>
                            <input type="number" name="passing_marks" id="passing_marks" value="{{ old('passing_marks', 60) }}" min="0" step="0.5" required
                                   class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800">
                        </div>
                        <div>
                            <label for="attempts_allowed" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.attempts_allowed') }} <span class="text-red-500">*</span></label>
                            <input type="number" name="attempts_allowed" id="attempts_allowed" value="{{ old('attempts_allowed', 1) }}" min="1" max="10" required
                                   class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <label for="start_time" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.start_time') }}</label>
                            <input type="datetime-local" name="start_time" id="start_time" value="{{ old('start_time') }}"
                                   class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800">
                        </div>
                        <div>
                            <label for="end_time" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.end_time') }}</label>
                            <input type="datetime-local" name="end_time" id="end_time" value="{{ old('end_time') }}"
                                   class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800">
                        </div>
                    </div>
                </div>

                <!-- إعدادات العرض والحالة -->
                <div class="space-y-6 pt-6 border-t border-slate-200">
                    <h2 class="text-lg font-bold text-slate-800 border-b border-slate-200 pb-2">{{ __('instructor.display_settings') }}</h2>
                    <div class="flex flex-wrap gap-6">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="randomize_questions" value="1" {{ old('randomize_questions') ? 'checked' : '' }} class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span class="text-sm font-medium text-slate-700">{{ __('instructor.randomize_questions') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="randomize_options" value="1" {{ old('randomize_options') ? 'checked' : '' }} class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span class="text-sm font-medium text-slate-700">{{ __('instructor.randomize_options') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="show_results_immediately" value="1" {{ old('show_results_immediately', true) ? 'checked' : '' }} class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span class="text-sm font-medium text-slate-700">{{ __('instructor.show_results_immediately') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="show_correct_answers" value="1" {{ old('show_correct_answers') ? 'checked' : '' }} class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span class="text-sm font-medium text-slate-700">{{ __('instructor.show_correct_answers') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="show_explanations" value="1" {{ old('show_explanations') ? 'checked' : '' }} class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span class="text-sm font-medium text-slate-700">{{ __('instructor.show_explanations') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="allow_review" value="1" {{ old('allow_review', true) ? 'checked' : '' }} class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span class="text-sm font-medium text-slate-700">{{ __('instructor.allow_review') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span class="text-sm font-medium text-slate-700">{{ __('instructor.exam_active') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="show_in_sidebar" value="1" {{ old('show_in_sidebar', true) ? 'checked' : '' }} class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span class="text-sm font-medium text-slate-700">{{ __('instructor.show_in_sidebar') }}</span>
                        </label>
                    </div>
                    <div class="max-w-xs">
                        <label for="sidebar_position" class="block text-sm font-semibold text-slate-700 mb-1">{{ __('instructor.sidebar_position') }}</label>
                        <input type="number" name="sidebar_position" id="sidebar_position" value="{{ old('sidebar_position', 1) }}" min="1" max="10"
                               class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 text-slate-800">
                    </div>
                </div>

                <!-- نصائح وأزرار -->
                <div class="pt-6 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="bg-sky-50 border border-sky-200 rounded-xl p-4 text-sm text-sky-800 max-w-md">
                        <span class="font-semibold">{{ __('instructor.tips') }}:</span> {{ __('instructor.tip_after_create_exam') }}
                    </div>
                    <div class="flex gap-3 shrink-0">
                        <button type="submit" class="px-6 py-2.5 bg-sky-600 hover:bg-sky-700 text-white rounded-xl font-semibold transition-colors">
                            <i class="fas fa-save ml-2"></i>
                            {{ __('instructor.create_exam_btn') }}
                        </button>
                        <a href="{{ route('instructor.exams.index') }}" class="px-6 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold transition-colors">
                            {{ __('common.cancel') }}
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function loadLessons() {
    const courseId = document.getElementById('advanced_course_id').value;
    const lessonSelect = document.getElementById('course_lesson_id');
    
    lessonSelect.innerHTML = '<option value="">اختبار عام للكورس</option>';
    
    if (courseId) {
        fetch(`/instructor/api/courses/${courseId}/lessons-list`)
            .then(response => response.json())
            .then(lessons => {
                (Array.isArray(lessons) ? lessons : []).forEach(lesson => {
                    const option = document.createElement('option');
                    option.value = lesson.id;
                    option.textContent = lesson.title || ('درس ' + (lesson.order || ''));
                    lessonSelect.appendChild(option);
                });
            })
            .catch(error => console.error('Error loading lessons:', error));
    }
}

function toggleCourseType() {
    const type = (document.querySelector('input[name="course_type"]:checked') || {}).value || 'online';
    const onlineWrap = document.getElementById('online-course-wrap');
    const offlineWrap = document.getElementById('offline-course-wrap');
    const lessonWrap = document.getElementById('lesson-wrap');
    const advancedSelect = document.getElementById('advanced_course_id');
    const offlineSelect = document.getElementById('offline_course_id');
    
    if (type === 'offline') {
        onlineWrap.classList.add('hidden');
        offlineWrap.classList.remove('hidden');
        lessonWrap.classList.add('hidden');
        advancedSelect.removeAttribute('required');
        advancedSelect.disabled = true;
        advancedSelect.value = '';
        if (offlineSelect) offlineSelect.disabled = false;
    } else {
        onlineWrap.classList.remove('hidden');
        offlineWrap.classList.add('hidden');
        lessonWrap.classList.remove('hidden');
        advancedSelect.setAttribute('required', 'required');
        advancedSelect.disabled = false;
        if (offlineSelect) { offlineSelect.disabled = true; offlineSelect.value = ''; }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('input[name="course_type"]').forEach(function(radio) {
        radio.addEventListener('change', toggleCourseType);
    });
    toggleCourseType();
    const courseId = document.getElementById('advanced_course_id').value;
    if (courseId) loadLessons();
});

document.querySelector('form').addEventListener('submit', function() {
    const type = (document.querySelector('input[name="course_type"]:checked') || {}).value || 'online';
    if (type === 'offline') {
        document.getElementById('advanced_course_id').disabled = true;
        document.getElementById('course_lesson_id').disabled = true;
    } else {
        var off = document.getElementById('offline_course_id');
        if (off) off.disabled = true;
    }
});
</script>
@endpush
</div>{{-- /dk-fp --}}
@endsection
