@extends('layouts.instructor-desk')

@section('title', 'المحتوى')

@php
    $editUrl = function ($row) {
        return match ($row->type) {
            'lecture' => route('instructor.lectures.edit', $row->item),
            'assignment' => route('instructor.assignments.edit', $row->item),
            'exam' => route('instructor.exams.edit', $row->item),
            'pattern' => route('instructor.learning-patterns.edit', [$row->course_id, $row->item]),
            default => route('instructor.courses.curriculum', $row->course_id),
        };
    };
    $typeTitle = ! empty($filters['type']) && isset($types[$filters['type']]) ? $types[$filters['type']]['label'] : null;
@endphp

@section('content')
<div class="dk-h1row">
    <h1>المحتوى</h1>
    <span class="dk-sub1">كل محاضرات وواجبات واختبارات كورساتك في مكان واحد</span>
    <div class="dk-acts">
        <a class="dk-btn" href="{{ route('instructor.lectures.create', array_filter(['course_id' => $filters['course']])) }}"><i class="fas fa-plus"></i> محاضرة</a>
        <a class="dk-btn dk-ghost" href="{{ route('instructor.assignments.create', array_filter(['advanced_course_id' => $filters['course']])) }}"><i class="fas fa-plus"></i> واجب</a>
        <a class="dk-btn dk-ghost" href="{{ route('instructor.exams.create', array_filter(['advanced_course_id' => $filters['course']])) }}"><i class="fas fa-plus"></i> اختبار</a>
    </div>
</div>

@php($segQuery = fn ($type) => array_filter(array_merge(request()->except(['type', 'page']), ['type' => $type])))
<nav class="dk-seg" aria-label="نوع المحتوى">
    <a href="{{ route('instructor.content.index', $segQuery(null)) }}" class="{{ $filters['type'] === '' ? 'is-on' : '' }}">الكل <b>{{ $allCount }}</b></a>
    @foreach($types as $key => $def)
        @continue(! ($typeCounts[$key] ?? 0) && $filters['type'] !== $key)
        <a href="{{ route('instructor.content.index', $segQuery($key)) }}" class="{{ $filters['type'] === $key ? 'is-on' : '' }}">{{ $def['label'] }} <b>{{ $typeCounts[$key] ?? 0 }}</b></a>
    @endforeach
</nav>

<form method="get" action="{{ route('instructor.content.index') }}" class="dk-filters" role="search">
    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="ابحث بالعنوان أو الكورس أو الوحدة" aria-label="بحث">
    <select name="course" aria-label="الكورس" onchange="this.form.submit()">
        <option value="">كل الكورسات</option>
        @foreach($courses as $c)
            <option value="{{ $c->id }}" @selected((string) $filters['course'] === (string) $c->id)>{{ $c->title }}</option>
        @endforeach
    </select>
    @if($filters['type'] !== '')<input type="hidden" name="type" value="{{ $filters['type'] }}">@endif
    <select name="state" aria-label="الحالة" onchange="this.form.submit()">
        <option value="">كل الحالات</option>
        <option value="active" @selected($filters['state'] === 'active')>ظاهر للطلاب</option>
        <option value="hidden" @selected($filters['state'] === 'hidden')>مخفي</option>
        <option value="restricted" @selected($filters['state'] === 'restricted')>ظهور محدود (منحة)</option>
    </select>
    <button type="submit" class="dk-btn dk-dark">بحث</button>
    @if(array_filter($filters))
        <a class="dk-btn dk-ghost" href="{{ route('instructor.content.index') }}">مسح الفلاتر</a>
    @endif
</form>
<div class="dk-lvtools">
    <span>{{ $items->total() }} عنصر</span>
    @if($items->total())<span style="margin-inline-start:auto">{{ $items->firstItem() }} – {{ $items->lastItem() }} من {{ $items->total() }}</span>@endif
</div>
<div class="dk-lv dk-tw">
    <table class="dk-tbl">
        <thead><tr><th>النوع</th><th>العنوان</th><th>الكورس</th><th>الوحدة</th><th>الظهور</th><th>آخر تعديل</th><th></th></tr></thead>
        <tbody>
        @forelse($items as $row)
            <tr>
                <td><span class="dk-typ dk-t-{{ $row->type }}">{{ $row->type_label }}</span></td>
                <td><a class="dk-rl" href="{{ $editUrl($row) }}">{{ $row->title }}</a></td>
                <td>{{ $row->course_title }}</td>
                <td>{{ $row->section_title }}</td>
                <td>
                    @if(! $row->active)
                        <span class="dk-st dk-mute">مخفي</span>
                    @elseif($row->restricted)
                        <span class="dk-st dk-warn">محدود (منحة)</span>
                    @else
                        <span class="dk-st dk-good">ظاهر</span>
                    @endif
                </td>
                <td class="dk-num dk-dim">{{ $row->updated_at ? \Illuminate\Support\Carbon::parse($row->updated_at)->format('d-m-Y') : '—' }}</td>
                <td style="white-space:nowrap">
                    <a class="dk-btn dk-sm dk-ghost" href="{{ $editUrl($row) }}">تعديل</a>
                    <a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.courses.curriculum', $row->course_id) }}">في المنهج</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="dk-empty">
                @if(array_filter($filters))
                    مفيش نتايج بالفلاتر دي.
                @else
                    مفيش محتوى في المنهج لسه. افتح منهج أي كورس من «الكورسات» وابدأ تضيف وحدات ومحاضرات.
                @endif
            </td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if($items->hasPages())
    <div class="dk-pager">{{ $items->links() }}</div>
@endif
@endsection
