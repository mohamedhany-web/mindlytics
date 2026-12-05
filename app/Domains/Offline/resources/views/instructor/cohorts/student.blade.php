@extends('layouts.instructor-desk')

@section('title', $student->name)

@php
    $C = \Illuminate\Support\Carbon::class;
    $attLabel = ['present' => ['حاضر', 'dk-good'], 'late' => ['متأخر', 'dk-warn'], 'absent' => ['غايب', 'dk-bad'], 'excused' => ['بعذر', 'dk-info']];
    $score = $m['score'];
    $cls = $score < 50 ? 'is-bad' : ($score < 70 ? 'is-warn' : 'is-good');
@endphp

@section('content')
@include('offline::instructor.cohorts.partials.head', ['active' => 'students'])
@if($errors->any())<div class="dk-alert dk-err" style="margin-bottom:14px">{{ $errors->first() }}</div>@endif

<div class="dk-stud">
    <div class="dk-stud-id">
        <span class="dk-avatar" style="width:46px;height:46px;font-size:18px">{{ mb_substr($student->name, 0, 1) }}</span>
        <div>
            <h2>{{ $student->name }}</h2>
            <span class="dk-rec-tags">
                {!! $m['channel'] === 'online' ? '<span class="dk-st dk-info">أونلاين</span>' : '<span class="dk-st dk-mute">حضوري</span>' !!}
                @if($m['team'])<span class="dk-teamtag" style="--c:{{ $m['team']->color ?? '#0F7C8C' }}">{{ $m['team']->name }}@if((int) $m['team']->leader_id === (int) $student->id) · القائد @endif</span>@endif
                @if($m['warning'])<span class="dk-st {{ $m['warning']->level === 'at_risk' ? 'dk-bad' : 'dk-warn' }}">{{ $m['warning']->label() }}</span>@endif
            </span>
        </div>
    </div>
    <div class="dk-stud-score {{ $cls }}" data-score="{{ $score }}">
        <b class="dk-num">{{ $score }}</b><span>نقطة التزام من {{ $policy['base_points'] }}</span>
        <span class="dk-meter {{ $cls }}"><i style="width:{{ max(0, min(100, $score)) }}%"></i></span>
    </div>
</div>

<div class="dk-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
    <div class="dk-kpi"><span class="dk-chip dk-c-blue"><i class="fas fa-user-check"></i></span><span><b class="dk-num">{{ $m['attendance_rate'] === null ? '—' : $m['attendance_rate'].'%' }}</b><span>حضور ({{ $m['present'] + $m['late'] }} من {{ $m['held'] }})</span></span></div>
    <div class="dk-kpi"><span class="dk-chip dk-c-bad"><i class="fas fa-user-xmark"></i></span><span><b class="dk-num">{{ $m['absent'] }}</b><span>غياب · {{ $m['late'] }} تأخير · {{ $m['excused'] }} بعذر</span></span></div>
    <div class="dk-kpi"><span class="dk-chip dk-c-warn"><i class="fas fa-file-circle-xmark"></i></span><span><b class="dk-num">{{ $m['tasks_missed'] }}</b><span>مهام فاتت · {{ $m['tasks_late'] }} متأخرة</span></span></div>
    <div class="dk-kpi"><span class="dk-chip"><i class="fas fa-triangle-exclamation"></i></span><span><b class="dk-num">{{ $warnings->whereNull('resolved_at')->count() }}</b><span>إنذار مفتوح</span></span></div>
</div>

<div class="dk-grid">
    <div class="dk-stack">
        <section class="dk-card">
            <div class="dk-dh"><span class="dk-chip"><i class="fas fa-receipt"></i></span><h2>سجل النقاط<small>كل خصم وسببه، والطالب شايف نفس السجل</small></h2></div>
            @if($events->isEmpty())
                <div class="dk-empty">مفيش خصومات ولا مكافآت. الطالب على {{ $policy['base_points'] }} نقطة.</div>
            @else
                <ul class="dk-tasks">
                    @foreach($events as $ev)
                        <li class="dk-task" style="grid-template-columns:minmax(0,1fr) auto">
                            <span><span class="dk-t-title">{{ $ev->label() }}</span>
                                <span class="dk-t-meta">{{ $ev->note }} · {{ optional($ev->occurred_at)->format('Y-m-d') }}@if($ev->creator) · بواسطة {{ $ev->creator->name }}@endif</span></span>
                            <b class="dk-num {{ $ev->points < 0 ? 'dk-neg' : 'dk-pos' }}">{{ $ev->points > 0 ? '+' : '' }}{{ $ev->points }}</b>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="dk-card">
            <div class="dk-dh"><span class="dk-chip dk-c-blue"><i class="fas fa-calendar-check"></i></span><h2>الحضور</h2></div>
            <div class="dk-tw"><table class="dk-tbl">
                <thead><tr><th>السيشن</th><th>الحالة</th><th>ملاحظة</th></tr></thead>
                <tbody>
                @forelse($sessions as $s)
                    @php $mk = $marks[$s->id] ?? null; @endphp
                    <tr>
                        <td>{{ $C::parse($s->session_date)->locale('ar')->translatedFormat('D j M') }}<span class="dk-sub">{{ $s->title }}</span></td>
                        <td>@if($s->status === 'cancelled')<span class="dk-st dk-mute">ملغية</span>@elseif($mk)<span class="dk-st {{ $attLabel[$mk->status][1] }}">{{ $attLabel[$mk->status][0] }}</span>@elseif(\Illuminate\Support\Carbon::parse($s->session_date)->isFuture())<span class="dk-dim">جاية</span>@else<span class="dk-dim">ماتسجّلش</span>@endif</td>
                        <td class="dk-dim">{{ optional($mk)->notes }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="dk-empty">مفيش سيشنات.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>

        <section class="dk-card">
            <div class="dk-dh"><span class="dk-chip dk-c-warn"><i class="fas fa-list-check"></i></span><h2>المهام</h2></div>
            <ul class="dk-tasks">
                @forelse($tasks as $row)
                    @php $sub = $row['sub']; $due = $row['due']; @endphp
                    <li class="dk-task" style="grid-template-columns:minmax(0,1fr) auto">
                        <span><a class="dk-rl" href="{{ route('instructor.cohorts.tasks.show', [$group, $row['task']]) }}">{{ $row['task']->title }}</a>
                            <span class="dk-t-meta">{{ $row['task']->isTeamTask() ? 'فريق' : 'فردية' }} · آخر ميعاد {{ optional($due)->format('Y-m-d') ?? '—' }}</span></span>
                        <span>
                            @if($sub && $sub->status === 'graded')<span class="dk-st dk-good">{{ $sub->memberExcluded((int) $student->id) ? 'ماشاركش' : (float) $sub->score.' / '.(int) $row['task']->max_score }}</span>
                            @elseif($sub && $sub->submitted_at)<span class="dk-st dk-info">اتسلّمت</span>
                            @elseif($due && $due->isPast())<span class="dk-st dk-bad">ماتسلّمتش</span>
                            @else<span class="dk-st dk-mute">لسه</span>@endif
                        </span>
                    </li>
                @empty
                    <li class="dk-task"><span class="dk-dim">مفيش مهام.</span></li>
                @endforelse
            </ul>
        </section>
    </div>

    <aside class="dk-stack">
        <section class="dk-card">
            <div class="dk-dh"><span class="dk-chip dk-c-good"><i class="fas fa-plus-minus"></i></span><h2>مكافأة أو خصم<small>بسبب مكتوب، والطالب بيوصله إشعار</small></h2></div>
            <form method="POST" action="{{ route('instructor.cohorts.students.adjust', [$group, $student]) }}" class="dk-form">
                @csrf
                <div class="dk-modes dk-modes-sm">
                    <label class="dk-mode"><input type="radio" name="sign" value="1" checked><span><b>مكافأة</b><small>مشاركة، مساعدة زمايله</small></span></label>
                    <label class="dk-mode"><input type="radio" name="sign" value="-1"><span><b>خصم</b><small>سلوك، تقصير</small></span></label>
                </div>
                <div class="dk-field"><label for="adj-pts">النقاط</label><input id="adj-pts" type="number" min="1" max="50" value="5" required data-adj-abs></div>
                <input type="hidden" name="points" value="5" data-adj-points>
                <div class="dk-field"><label for="adj-note">السبب</label><input id="adj-note" type="text" name="note" required minlength="3" maxlength="300" placeholder="مثلاً: شرح الحل لزمايله"></div>
                <button type="submit" class="dk-btn dk-teal">سجّل</button>
            </form>
        </section>

        <section class="dk-card">
            <div class="dk-dh"><span class="dk-chip dk-c-bad"><i class="fas fa-triangle-exclamation"></i></span><h2>الإنذارات</h2></div>
            @if($warnings->isEmpty())
                <div class="dk-empty">مفيش إنذارات.</div>
            @else
                <ul class="dk-tasks">
                    @foreach($warnings as $w)
                        <li class="dk-task" style="grid-template-columns:minmax(0,1fr)">
                            <span>
                                <span class="dk-st {{ $w->level === 'at_risk' ? 'dk-bad' : ($w->level === 'warning' ? 'dk-warn' : 'dk-info') }}">{{ $w->label() }}</span>
                                <span class="dk-t-title" style="margin-inline-start:6px">{{ $w->reason }}</span>
                                <span class="dk-t-meta">{{ $w->created_at->format('Y-m-d') }}@if($w->resolved_at) · اتقفل: {{ \App\Domains\Offline\Models\CohortWarning::RESOLUTIONS[$w->resolution] ?? $w->resolution }}@endif</span>
                            </span>
                            @unless($w->resolved_at)
                                <form method="POST" action="{{ route('instructor.cohorts.warnings.resolve', [$group, $w]) }}" class="dk-row" style="display:flex;gap:6px;margin-top:6px;flex-wrap:wrap">
                                    @csrf
                                    <select name="resolution" class="dk-select">
                                        <option value="contacted">اتكلمت معاه</option>
                                        <option value="cleared">اتحلّت</option>
                                    </select>
                                    <input type="text" name="note" maxlength="500" placeholder="ملاحظة" class="dk-select" style="flex:1;min-width:120px">
                                    <button type="submit" class="dk-btn dk-sm dk-ghost">اقفل</button>
                                </form>
                            @endunless
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </aside>
</div>

@push('scripts')
<script>
(function () {
    var abs = document.querySelector('[data-adj-abs]'), out = document.querySelector('[data-adj-points]');
    if (!abs || !out) return;
    function sync() { var s = document.querySelector('input[name=sign]:checked'); out.value = (s && s.value === '-1' ? -1 : 1) * Math.abs(parseInt(abs.value || '0', 10)); }
    document.querySelectorAll('input[name=sign]').forEach(function (r) { r.addEventListener('change', sync); });
    abs.addEventListener('input', sync); sync();
})();
</script>
@endpush
@endsection
