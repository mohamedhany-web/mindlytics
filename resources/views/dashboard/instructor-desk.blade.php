@extends('layouts.instructor-desk')

@section('title', 'الرئيسية')

@php
    $dateLabel = now()->locale('ar')->translatedFormat('l j F Y');
    $ago = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->locale('ar')->diffForHumans() : '—';
    try {
        $attendanceDue = app(\App\Domains\Offline\Services\CohortService::class)->attendanceDueFor(auth()->user());
    } catch (\Throwable $e) {
        $attendanceDue = collect();
    }
    $taskCount = $attendanceDue->count() + $pendingByAssignment->count() + $scholarshipPending->count();
@endphp

@section('content')
<div class="dk-h1row">
    <h1>اليوم</h1>
    <span class="dk-sub1">{{ $dateLabel }}</span>
    <div class="dk-acts">
        @if(Route::has('instructor.lectures.create'))<a class="dk-btn" href="{{ route('instructor.lectures.create') }}"><i class="fas fa-plus"></i> محاضرة</a>@endif
        @if(Route::has('instructor.assignments.create'))<a class="dk-btn dk-ghost" href="{{ route('instructor.assignments.create') }}"><i class="fas fa-plus"></i> واجب</a>@endif
    </div>
</div>

<div class="dk-kpis">
    <a class="dk-kpi" href="{{ route('instructor.grading.index') }}"><span class="dk-chip dk-c-bad"><i class="fas fa-check-double"></i></span><span><b class="{{ $pendingTotal ? 'dk-is-bad' : '' }} dk-num">{{ $pendingTotal }}</b><span>مستني تصحيح</span></span></a>
    <a class="dk-kpi" href="{{ route('instructor.scholarships.students.index', ['status' => 'registered']) }}"><span class="dk-chip dk-c-warn"><i class="fas fa-graduation-cap"></i></span><span><b class="{{ $scholarshipPending->count() ? 'dk-is-warn' : '' }} dk-num">{{ $scholarshipPending->count() }}</b><span>منح مستنية تفعيل</span></span></a>
    <a class="dk-kpi" href="{{ route('instructor.calendar') }}"><span class="dk-chip dk-c-blue"><i class="fas fa-calendar-day"></i></span><span><b class="dk-num">{{ $todayLectures->count() }}</b><span>محاضرات النهارده</span></span></a>
    <a class="dk-kpi" href="{{ route('instructor.courses.index') }}"><span class="dk-chip"><i class="fas fa-book"></i></span><span><b class="dk-num">{{ $courses->count() }}</b><span>كورساتي</span></span></a>
    <a class="dk-kpi" href="{{ route('instructor.courses.index') }}"><span class="dk-chip dk-c-good"><i class="fas fa-user-graduate"></i></span><span><b class="dk-num">{{ $activeStudents }}</b><span>طالب نشط</span></span></a>
</div>

<div class="dk-grid">
    <div class="dk-stack">
        <section class="dk-card">
            <div class="dk-dh">
                <span class="dk-chip dk-c-bad"><i class="fas fa-inbox"></i></span>
                <h2>مستني منك<small>{{ $taskCount ? $taskCount.' حاجة، الأقدم الأول' : 'مفيش حاجة متأخرة' }}</small></h2>
                @if($pendingTotal)<a href="{{ route('instructor.grading.index') }}">طابور التصحيح</a>@endif
            </div>
            @if($taskCount === 0)
                <div class="dk-empty" style="text-align:center;padding:30px 16px">
                    <span class="dk-chip dk-c-good" style="width:40px;height:40px;font-size:18px"><i class="fas fa-check"></i></span>
                    <p style="margin:8px 0 0;font-weight:700;color:var(--dk-ink)">مفيش حاجة مستنياك دلوقتي.</p>
                </div>
            @else
                <ul class="dk-tasks">
                    @foreach($attendanceDue->take(6) as $due)
                        <li class="dk-task" data-attendance-due="{{ $due['session']->id }}">
                            <span class="dk-chip dk-c-bad"><i class="fas fa-user-check"></i></span>
                            <span>
                                <span class="dk-t-title">سجّل حضور {{ $due['group']->name }}</span>
                                <span class="dk-t-meta">سيشن {{ \Illuminate\Support\Carbon::parse($due['session']->session_date)->locale('ar')->translatedFormat('l j F') }} · خلصت {{ $due['session']->ends_at->locale('ar')->diffForHumans() }}</span>
                            </span>
                            <span class="dk-t-acts">
                                <a class="dk-btn dk-sm dk-teal" href="{{ route('instructor.cohorts.attendance', [$due['group'], $due['session']]) }}">سجّل</a>
                            </span>
                        </li>
                    @endforeach
                    @foreach($pendingByAssignment as $row)
                        @continue(! $row['assignment'])
                        <li class="dk-task">
                            <span class="dk-chip dk-c-bad"><i class="fas fa-file-pen"></i></span>
                            <span>
                                <span class="dk-t-title">صحّح «{{ $row['assignment']->title }}»</span>
                                <span class="dk-t-meta">{{ $row['count'] }} تسليم مستني · أقدمها {{ $ago($row['oldest']) }}</span>
                            </span>
                            <span class="dk-t-acts">
                                <a class="dk-btn dk-sm dk-teal" href="{{ route('instructor.grading.index', ['assignment' => $row['assignment']->id]) }}">صحّح</a>
                            </span>
                        </li>
                    @endforeach
                    @foreach($scholarshipPending->take(6) as $reg)
                        <li class="dk-task">
                            <span class="dk-chip dk-c-warn"><i class="fas fa-graduation-cap"></i></span>
                            <span>
                                <span class="dk-t-title">تفعيل منحة: {{ $reg->user->name ?? 'طالب' }}</span>
                                <span class="dk-t-meta">{{ $reg->program->name ?? '' }} · سجّل {{ $ago($reg->registered_at ?? $reg->created_at) }}</span>
                            </span>
                            <span class="dk-t-acts">
                                <form method="POST" action="{{ route('instructor.scholarships.registrations.activate', $reg) }}" onsubmit="return confirm('تفعيل {{ e($reg->user->name ?? 'الطالب') }} في المنحة؟ هيوصله إيميل بالتفعيل.')">
                                    @csrf
                                    <button type="submit" class="dk-btn dk-sm dk-teal">فعّل</button>
                                </form>
                                <a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.scholarships.show', $reg->scholarship_program_id) }}">التفاصيل</a>
                            </span>
                        </li>
                    @endforeach
                </ul>
                @if($scholarshipPending->count() > 6)
                    <div class="dk-empty" style="border-top:1px solid var(--dk-line)"><a class="dk-rl" href="{{ route('instructor.scholarships.students.index', ['status' => 'registered']) }}">و{{ $scholarshipPending->count() - 6 }} طلبات منح تانية</a></div>
                @endif
            @endif
        </section>

        <section class="dk-card">
            <div class="dk-dh">
                <span class="dk-chip"><i class="fas fa-book"></i></span>
                <h2>كورساتي<small>الكورسات اللي الإدارة عيّنتك عليها</small></h2>
                <a href="{{ route('instructor.courses.index') }}">كل الكورسات</a>
            </div>
            @if($courses->isEmpty())
                <div class="dk-empty">مفيش كورسات متعيّن عليها لسه. الإدارة هي اللي بتعيّن المدرّب على الكورس.</div>
            @else
                <div class="dk-tw"><table class="dk-tbl">
                    <thead><tr><th>الكورس</th><th>الطلاب</th><th>مستني تصحيح</th><th>المحاضرة الجاية</th><th></th></tr></thead>
                    <tbody>
                    @foreach($courses as $course)
                        <tr data-course-students="{{ $course->id }}:{{ (int) $course->visible_students_count }}">
                            <td><a class="dk-rl" href="{{ route('instructor.courses.show', $course) }}">{{ $course->title }}</a>
                                <span class="dk-sub">{!! $course->is_active ? '<span class="dk-st dk-good">شغّال</span>' : '<span class="dk-st dk-mute">موقوف</span>' !!}</span></td>
                            <td class="dk-num">{{ (int) $course->visible_students_count }}</td>
                            <td class="dk-num">{!! ($n = (int) ($pendingByCourse[$course->id] ?? 0)) ? '<span class="dk-st dk-bad">'.$n.'</span>' : '<span class="dk-dim">0</span>' !!}</td>
                            <td class="dk-num">{{ isset($nextLectures[$course->id]) ? \Illuminate\Support\Carbon::parse($nextLectures[$course->id])->format('d-m · H:i') : '—' }}</td>
                            <td style="white-space:nowrap;text-align:left">
                                <a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.courses.curriculum', $course) }}">المنهج</a>
                                <a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.lectures.create', ['course_id' => $course->id]) }}"><i class="fas fa-plus"></i> محاضرة</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </section>
    </div>

    <div class="dk-stack">
        <section class="dk-card">
            <div class="dk-dh">
                <span class="dk-chip dk-c-blue"><i class="fas fa-calendar-day"></i></span>
                <h2>جدول النهارده</h2>
                <a href="{{ route('instructor.calendar') }}">التقويم</a>
            </div>
            @if($todayLectures->isEmpty())
                <div class="dk-empty">مفيش محاضرات مجدولة النهارده.</div>
            @else
                <ul class="dk-tasks">
                    @foreach($todayLectures as $lecture)
                        <li class="dk-task">
                            <span class="dk-num" style="font-weight:700;min-width:44px">{{ optional($lecture->scheduled_at)->format('H:i') }}</span>
                            <span>
                                <a class="dk-rl" href="{{ route('instructor.lectures.show', $lecture) }}">{{ $lecture->title }}</a>
                                <span class="dk-t-meta">{{ $lecture->course->title ?? '' }}@if($lecture->duration_minutes) · {{ $lecture->duration_minutes }} دقيقة @endif</span>
                            </span>
                            <span class="dk-t-acts">
                                <a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.attendance.lecture', $lecture) }}"><i class="fas fa-user-check"></i> الحضور</a>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="dk-card">
            <div class="dk-dh">
                <span class="dk-chip"><i class="fas fa-bolt"></i></span>
                <h2>اعمل بسرعة</h2>
            </div>
            <ul class="dk-tasks">
                <li class="dk-task" style="grid-template-columns:auto minmax(0,1fr)"><span class="dk-chip dk-c-blue"><i class="fas fa-layer-group"></i></span><span><a class="dk-rl" href="{{ route('instructor.content.index') }}">دوّر في كل المحتوى</a><span class="dk-t-meta">محاضرات وواجبات واختبارات كل كورساتك في مكان واحد</span></span></li>
                <li class="dk-task" style="grid-template-columns:auto minmax(0,1fr)"><span class="dk-chip dk-c-warn"><i class="fas fa-graduation-cap"></i></span><span><a class="dk-rl" href="{{ route('instructor.scholarships.index') }}">برامج المنح</a><span class="dk-t-meta">التفعيل والمجموعات والظهور</span></span></li>
                @if(Route::has('instructor.management-requests.create'))
                <li class="dk-task" style="grid-template-columns:auto minmax(0,1fr)"><span class="dk-chip"><i class="fas fa-paper-plane"></i></span><span><a class="dk-rl" href="{{ route('instructor.management-requests.create') }}">ابعت طلب للإدارة</a><span class="dk-t-meta">تعديل بيانات كورس أو أي طلب تاني</span></span></li>
                @endif
            </ul>
        </section>
    </div>
</div>
@endsection
