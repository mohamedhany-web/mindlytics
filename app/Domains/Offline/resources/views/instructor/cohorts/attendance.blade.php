@extends('layouts.instructor-desk')

@section('title', 'حضور '.$group->name)

@php
    $C = \Illuminate\Support\Carbon::class;
    $opts = ['present' => ['حاضر', 'fa-check'], 'late' => ['متأخر', 'fa-clock'], 'absent' => ['غايب', 'fa-xmark'], 'excused' => ['بعذر', 'fa-envelope-open-text']];
    $isEdit = $marks->isNotEmpty();
@endphp

@section('content')
@include('offline::instructor.cohorts.partials.head', ['active' => 'sessions'])

<form method="POST" action="{{ route('instructor.cohorts.attendance.save', [$group, $session]) }}" class="dk-att" data-attendance-form>
    @csrf
    <div class="dk-att-bar">
        <div>
            <b>حضور سيشن {{ $C::parse($session->session_date)->locale('ar')->translatedFormat('l j F') }}{{ $session->start_time ? ' · '.substr($session->start_time, 0, 5) : '' }}</b>
            <span>{{ $enrollments->count() }} طالب حضوري وأونلاين في كشف واحد. {{ $isEdit ? 'ده تعديل لكشف متسجّل.' : 'الكل متعلّم حاضر؛ غيّر الغايبين والمتأخرين بس.' }}</span>
        </div>
        <div class="dk-att-count" aria-live="polite">
            <span data-count="present">0</span> حاضر · <span data-count="late">0</span> متأخر · <span data-count="absent">0</span> غايب · <span data-count="excused">0</span> بعذر
        </div>
    </div>
    @if($errors->any())<div class="dk-alert dk-err">{{ $errors->first() }}</div>@endif

    <div class="dk-card">
        <div class="dk-att-tools">
            <span class="dk-dim">علّم الكل:</span>
            @foreach($opts as $k => [$label, $icon])
                <button type="button" class="dk-btn dk-sm dk-ghost" data-all="{{ $k }}"><i class="fas {{ $icon }}"></i> {{ $label }}</button>
            @endforeach
            <input type="search" class="dk-att-find" placeholder="دوّر على طالب…" data-find aria-label="دوّر على طالب">
        </div>
        <ul class="dk-att-list">
            @foreach($enrollments as $e)
                @php $sid = (int) $e->user_id; $cur = old('status.'.$sid, optional($marks[$sid] ?? null)->status ?? 'present'); $team = $teams[$sid] ?? null; @endphp
                <li data-name="{{ mb_strtolower($e->student->name) }}">
                    <span class="dk-att-who">
                        <b>{{ $e->student->name }}</b>
                        <span>{!! $e->enrollment_channel === 'online' ? '<span class="dk-st dk-info"><i class="fas fa-wifi"></i> أونلاين</span>' : '<span class="dk-st dk-mute"><i class="fas fa-building"></i> حضوري</span>' !!}
                            @if($team)<span class="dk-teamtag" style="--c:{{ $team->color ?? '#0F7C8C' }}">{{ $team->name }}</span>@endif</span>
                    </span>
                    <span class="dk-att-opts" role="radiogroup" aria-label="حالة {{ $e->student->name }}">
                        @foreach($opts as $k => [$label, $icon])
                            <label class="dk-att-o dk-att-{{ $k }}">
                                <input type="radio" name="status[{{ $sid }}]" value="{{ $k }}" @checked($cur === $k)>
                                <span><i class="fas {{ $icon }}"></i>{{ $label }}</span>
                            </label>
                        @endforeach
                    </span>
                    <input type="text" name="note[{{ $sid }}]" class="dk-att-note" maxlength="300" placeholder="ملاحظة (اختياري)" value="{{ old('note.'.$sid, optional($marks[$sid] ?? null)->notes) }}">
                </li>
            @endforeach
        </ul>
    </div>
    <div class="dk-savebar">
        <button type="submit" class="dk-btn dk-teal"><i class="fas fa-check"></i> حفظ الحضور</button>
        <a class="dk-btn dk-ghost" href="{{ route('instructor.cohorts.show', [$group, 'tab' => 'sessions']) }}">رجوع</a>
        <span class="dk-dim">بعد الحفظ: الغايب بيتخصم منه {{ abs((int) config('cohort.points.absent')) }} نقطة ويوصله إشعار، والإنذارات بتتحسب لوحدها.</span>
    </div>
</form>

@push('scripts')
<script>
(function () {
    var form = document.querySelector('[data-attendance-form]');
    if (!form) return;
    function recount() {
        var c = {present: 0, late: 0, absent: 0, excused: 0};
        form.querySelectorAll('input[type=radio]:checked').forEach(function (r) { c[r.value]++; });
        Object.keys(c).forEach(function (k) { var el = form.querySelector('[data-count="' + k + '"]'); if (el) el.textContent = c[k]; });
    }
    form.addEventListener('change', recount);
    form.querySelectorAll('[data-all]').forEach(function (b) {
        b.addEventListener('click', function () {
            var v = b.getAttribute('data-all');
            form.querySelectorAll('.dk-att-list li:not([hidden]) input[value="' + v + '"]').forEach(function (r) { r.checked = true; });
            recount();
        });
    });
    var find = form.querySelector('[data-find]');
    if (find) find.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    if (find) find.addEventListener('input', function () {
        var q = find.value.trim().toLowerCase();
        form.querySelectorAll('.dk-att-list li').forEach(function (li) { li.hidden = q && li.getAttribute('data-name').indexOf(q) === -1; });
    });
    recount();
})();
</script>
@endpush
@endsection
