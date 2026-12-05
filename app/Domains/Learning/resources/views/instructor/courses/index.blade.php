@extends('layouts.instructor-desk')

@section('title', __('instructor.my_courses'))

@php
    $levelLabel = fn ($level) => match ($level) {
        'beginner' => __('instructor.beginner'),
        'intermediate' => __('instructor.intermediate'),
        'advanced' => __('instructor.advanced'),
        default => $level ?: '—',
    };
@endphp

@section('content')
<div class="dk-crumbs">الكورسات</div>
<div class="dk-h1row">
    <h1>الكورسات الأونلاين</h1>
    <div class="dk-acts">
        @if(Route::has('instructor.management-requests.create'))
            <a class="dk-btn dk-ghost" href="{{ route('instructor.management-requests.create') }}">طلب للإدارة</a>
        @endif
    </div>
</div>

<div class="dk-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
    <a class="dk-kpi" href="{{ route('instructor.courses.index') }}"><b class="dk-num">{{ $stats['total'] }}</b><span>كورسات متعيّن عليها</span></a>
    <a class="dk-kpi" href="{{ route('instructor.courses.index', ['status' => 'active']) }}"><b class="dk-num">{{ $stats['active'] }}</b><span>شغّالة</span></a>
    <a class="dk-kpi" href="{{ route('instructor.courses.index', ['status' => 'inactive']) }}"><b class="dk-num">{{ $stats['inactive'] }}</b><span>موقوفة</span></a>
    <span class="dk-kpi"><b class="dk-num">{{ $stats['total_students'] }}</b><span>طالب نشط</span></span>
</div>

<form method="get" action="{{ route('instructor.courses.index') }}" class="dk-filters" role="search">
    <input type="search" name="search" value="{{ request('search') }}" placeholder="اسم الكورس أو وصفه" aria-label="بحث">
    <select name="status" aria-label="الحالة" onchange="this.form.submit()">
        <option value="">كل الحالات</option>
        <option value="active" @selected(request('status') === 'active')>شغّال</option>
        <option value="inactive" @selected(request('status') === 'inactive')>موقوف</option>
    </select>
    <button type="submit" class="dk-btn dk-slate">فلترة</button>
    @if(request()->filled('search') || request()->filled('status'))
        <a class="dk-btn dk-ghost" href="{{ route('instructor.courses.index') }}">مسح الفلاتر</a>
    @endif
</form>
<div class="dk-lvtools">
    <span>{{ $courses->total() }} كورس</span>
    @if($courses->total())<span style="margin-inline-start:auto">{{ $courses->firstItem() }} – {{ $courses->lastItem() }} من {{ $courses->total() }}</span>@endif
</div>
<div class="dk-lv dk-tw">
    <table class="dk-tbl">
        <thead><tr><th>الكورس</th><th>السنة / المادة</th><th>المستوى</th><th>المحاضرات</th><th>الطلاب النشطين</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        @forelse($courses as $course)
            <tr>
                <td>
                    <a class="dk-rl" href="{{ route('instructor.courses.show', $course) }}">{{ $course->title }}</a>
                    @if($course->is_scholarship_only || $course->scholarship_program_id)
                        <span class="dk-st dk-warn" style="margin-inline-start:6px">منحة</span>
                    @endif
                    @if($course->programming_language)<span class="dk-sub">{{ $course->programming_language }}</span>@endif
                </td>
                <td>{{ $course->academicYear->name ?? '—' }}<span class="dk-sub">{{ $course->academicSubject->name ?? '' }}</span></td>
                <td>{{ $levelLabel($course->level) }}</td>
                <td class="dk-num">{{ (int) $course->lectures_count }}</td>
                <td class="dk-num">{{ (int) $course->visible_students_count }}</td>
                <td>{!! $course->is_active ? '<span class="dk-st dk-good">شغّال</span>' : '<span class="dk-st dk-mute">موقوف</span>' !!}</td>
                <td style="white-space:nowrap">
                    <a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.courses.show', $course) }}">عرض</a>
                    <a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.courses.curriculum', $course) }}">المنهج</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="dk-empty">
                @if(request()->filled('search') || request()->filled('status'))
                    مفيش كورسات بالفلاتر دي.
                @else
                    مفيش كورسات متعيّنة عليك لسه. الإدارة هي اللي بتعيّن المدرّب على الكورس.
                @endif
            </td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if($courses->hasPages())
    <div class="dk-pager">{{ $courses->withQueryString()->links() }}</div>
@endif
@endsection
