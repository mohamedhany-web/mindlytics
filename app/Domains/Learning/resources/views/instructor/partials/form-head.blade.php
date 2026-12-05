{{--
    رأس صفحات الإنشاء والتعديل (محاضرة / واجب / اختبار).
    المتغيرات: $kind (lecture|assignment|exam), $title, $sub (اختياري), $course (AdvancedCourse|null), $back (رابط الرجوع), $item (للتعديل: اسم العنصر)
    $after: سطر يقول للمدرّب إيه اللي هيحصل بعد الحفظ (الإشعارات للطلاب) عشان مايتفاجئش.
--}}
@php
    $kinds = [
        'lecture' => ['icon' => 'fa-chalkboard-user', 'label' => 'محاضرة', 'list' => 'instructor.lectures.index'],
        'assignment' => ['icon' => 'fa-file-pen', 'label' => 'واجب', 'list' => 'instructor.assignments.index'],
        'exam' => ['icon' => 'fa-clipboard-check', 'label' => 'اختبار', 'list' => 'instructor.exams.index'],
    ];
    $k = $kinds[$kind] ?? $kinds['lecture'];
    $course = $course ?? null;
@endphp
<header class="dk-fh dk-fh-{{ $kind }}" data-form-head="{{ $kind }}">
    <span class="dk-fh-icon"><i class="fas {{ $k['icon'] }}"></i></span>
    <div class="dk-fh-main">
        <nav class="dk-crumbs">
            @if($course)
                <a href="{{ route('instructor.courses.index') }}">كورساتي</a><span>/</span>
                <a href="{{ route('instructor.courses.show', $course) }}">{{ $course->title }}</a><span>/</span>
            @else
                <a href="{{ route($k['list']) }}">{{ $k['label'] === 'محاضرة' ? 'المحاضرات' : ($k['label'] === 'واجب' ? 'الواجبات' : 'الاختبارات') }}</a><span>/</span>
            @endif
            <span>{{ $title }}</span>
        </nav>
        <h1>{{ $title }}@if(! empty($item))<small>{{ $item }}</small>@endif</h1>
        @if(! empty($sub))<p>{{ $sub }}</p>@endif
    </div>
    <div class="dk-fh-acts">
        @if($course)
            <a class="dk-btn dk-ghost" href="{{ route('instructor.courses.curriculum', $course) }}"><i class="fas fa-sitemap"></i> المنهج</a>
        @endif
        <a class="dk-btn dk-ghost" href="{{ $back }}"><i class="fas fa-arrow-right"></i> رجوع</a>
    </div>
    @if(! empty($after))
        <div class="dk-fh-after"><i class="fas fa-bell"></i> {{ $after }}</div>
    @endif
</header>
