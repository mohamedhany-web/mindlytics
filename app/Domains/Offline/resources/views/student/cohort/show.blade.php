@extends('layouts.student-dashboard')

@section('title', 'التزامي وفريقي')

@php
    $C = \Illuminate\Support\Carbon::class;
    $me = auth()->user();
    $score = $metrics['score'] ?? (int) $policy['base_points'];
    $ringColor = $score < 50 ? '#f4a29a' : ($score < 70 ? '#f3d38a' : '#aed9ea');
    $taskState = function ($row) {
        $sub = $row['sub']; $due = $row['due'];
        if ($sub && $sub->status === 'graded') {
            return $sub->memberExcluded((int) auth()->id()) ? ['ماشاركتش', 'scx-p-bad'] : ['اتصحّحت: '.(float) $sub->score.' / '.(int) $row['task']->max_score, 'scx-p-ok'];
        }
        if ($sub && $sub->status === 'returned') return ['اترجعت للتعديل', 'scx-p-wait'];
        if ($sub && $sub->submitted_at) return ['اتسلّمت', 'scx-p-info'];
        if ($due && $due->isPast()) return ['فات الميعاد', 'scx-p-bad'];
        return ['مستنية تسليم', 'scx-p-wait'];
    };
    $attCls = ['present' => 'p', 'late' => 'l', 'absent' => 'a', 'excused' => 'e'];
    $attTxt = ['present' => 'ح', 'late' => 'ت', 'absent' => 'غ', 'excused' => 'ع'];
@endphp

@push('styles')
@include('offline::student.cohort.partials.styles')
@endpush

@section('content')
<div class="scx" data-student-cohort="{{ $group->id }}">
    <section class="scx-hero">
        <div style="position:relative;z-index:1">
            <small>{{ $group->course->title ?? '' }}</small>
            <h1>{{ $group->name }}</h1>
            <div class="scx-tags">
                <span class="scx-tag">{{ $enrollment->enrollment_channel === 'online' ? 'بتحضر أونلاين' : 'بتحضر في المكان' }}</span>
                @if($team)<span class="scx-tag">{{ $team->name }}@if((int) $team->leader_id === (int) $me->id) · إنت القائد @endif</span>@endif
                @if($nextSession)<span class="scx-tag">السيشن الجاية: {{ $C::parse($nextSession->session_date)->locale('ar')->translatedFormat('l j F') }}{{ $nextSession->start_time ? ' · '.substr($nextSession->start_time, 0, 5) : '' }}</span>@endif
            </div>
        </div>
        <div class="scx-ring" style="--p:{{ max(0, min(100, $score)) }};--c:{{ $ringColor }}" title="نقاط الالتزام">
            <div><span><b>{{ $score }}</b><br>نقطة التزام</span></div>
        </div>
    </section>

    @foreach($warnings as $w)
        <div class="scx-warn {{ $w->level }}" style="margin:0" role="alert">
            <i class="fas fa-triangle-exclamation"></i> {{ $w->label() }}: {{ $w->reason }}.
            {{ $w->level === 'at_risk' ? 'الإدارة هتراجع استحقاقك للشهادة. اتكلم مع مدرّبك.' : ($w->level === 'warning' ? 'لو الوضع استمر هيأثر على تقييمك وشهادتك.' : 'حاول تلتزم بالحضور والمهام.') }}
        </div>
    @endforeach

    <div class="scx-stats">
        <div class="scx-stat"><b>{{ $metrics['attendance_rate'] === null ? '—' : $metrics['attendance_rate'].'%' }}</b><span>حضورك</span></div>
        <div class="scx-stat"><b>{{ $metrics['absent'] ?? 0 }}</b><span>غياب</span></div>
        <div class="scx-stat"><b>{{ $tasks->filter(fn ($r) => ! ($r['sub'] && $r['sub']->submitted_at) && ! ($r['due'] && $r['due']->isPast()))->count() }}</b><span>مهام مستنياك</span></div>
        <div class="scx-stat"><b>{{ $metrics['tasks_missed'] ?? 0 }}</b><span>مهام فاتت</span></div>
    </div>

    <div class="scx-grid">
        <div class="scx" style="gap:18px">
            <section class="scx-card" id="tasks">
                <div class="scx-ch"><span class="scx-bub" style="background:var(--sp-amber-soft)"><i class="fas fa-list-check"></i></span><h2>مهامي<small>الفردية ومهام الفريق</small></h2></div>
                @if($tasks->isEmpty())
                    <div class="scx-empty">مفيش مهام لسه.</div>
                @else
                    <div class="scx-list">
                        @foreach($tasks as $row)
                            @php [$lbl, $cls] = $taskState($row); $t = $row['task']; @endphp
                            <a class="scx-row" href="{{ route('student.cohort.tasks.show', [$group, $t]) }}">
                                <span class="scx-bub" style="background:{{ $t->isTeamTask() ? 'var(--sp-lilac)' : 'var(--sp-sky)' }}"><i class="fas {{ $t->isTeamTask() ? 'fa-people-group' : 'fa-user' }}"></i></span>
                                <span><b>{{ $t->title }}</b><small>{{ $t->isTeamTask() ? 'مهمة فريق' : 'مهمة فردية' }} · آخر ميعاد {{ $row['due'] ? $row['due']->locale('ar')->translatedFormat('l j F') : '—' }}</small></span>
                                <span class="scx-pill {{ $cls }}">{{ $lbl }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="scx-card">
                <div class="scx-ch"><span class="scx-bub" style="background:var(--sp-peach)"><i class="fas fa-receipt"></i></span><h2>نقاطي<small>بتبدأ بـ {{ $policy['base_points'] }} نقطة، وده سبب كل تغيير</small></h2></div>
                @if($events->isEmpty())
                    <div class="scx-empty">نقاطك كاملة. كمّل كده!</div>
                @else
                    <div class="scx-list">
                        @foreach($events as $ev)
                            <div class="scx-row" style="grid-template-columns:minmax(0,1fr) auto">
                                <span><b>{{ $ev->label() }}</b><small>{{ $ev->note }} · {{ optional($ev->occurred_at)->locale('ar')->translatedFormat('j F') }}</small></span>
                                <span class="scx-pts {{ $ev->points < 0 ? 'scx-neg' : 'scx-pos' }}">{{ $ev->points > 0 ? '+' : '' }}{{ $ev->points }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="scx" style="gap:18px">
            <section class="scx-card">
                <div class="scx-ch"><span class="scx-bub" style="background:var(--sp-lilac)"><i class="fas fa-people-group"></i></span><h2>فريقي</h2></div>
                @if(! $team)
                    <div class="scx-empty">لسه مش في فريق. المدرّب هيوزّع الفرق قريب.</div>
                @else
                    <div class="scx-team">
                        <div class="scx-team-name" style="--c:{{ $team->color ?? '#aed9ea' }}"><i></i>{{ $team->name }}</div>
                        <div class="scx-members">
                            @foreach($team->members as $mem)
                                <span class="scx-member {{ (int) $team->leader_id === (int) $mem->id ? 'is-lead' : '' }} {{ (int) $mem->id === (int) $me->id ? 'is-me' : '' }}">
                                    <span class="scx-av">{{ mb_substr($mem->name, 0, 1) }}</span>{{ $mem->name }}
                                    @if((int) $team->leader_id === (int) $mem->id)<i class="fas fa-crown" title="القائد"></i>@endif
                                    @if(($channels[$mem->id] ?? 'offline') === 'online')<i class="fas fa-wifi" title="أونلاين" style="color:#6b6b76;font-size:11px"></i>@endif
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div class="scx-note">{{ (int) $team->leader_id === (int) $me->id ? 'إنت قائد الفريق: إنت اللي بتسلّم مهام الفريق باسمكم.' : ($team->leader ? 'القائد '.$team->leader->name.' هو اللي بيسلّم مهام الفريق.' : 'الفريق لسه مالوش قائد.') }}</div>
                @endif
            </section>

            <section class="scx-card">
                <div class="scx-ch"><span class="scx-bub" style="background:var(--sp-mint)"><i class="fas fa-calendar-check"></i></span><h2>حضوري<small>ح حاضر · ت متأخر · غ غايب · ع بعذر</small></h2></div>
                @php $past = $sessions->filter(fn ($s) => $s->status !== 'cancelled' && \Illuminate\Support\Carbon::parse($s->session_date)->lte(today())); @endphp
                @if($past->isEmpty())
                    <div class="scx-empty">لسه مفيش سيشنات.</div>
                @else
                    <div class="scx-att">
                        @foreach($past as $s)
                            @php $mk = $marks[$s->id] ?? null; @endphp
                            <span class="{{ $mk ? $attCls[$mk->status] : '' }}" title="{{ $C::parse($s->session_date)->format('Y-m-d') }}{{ $mk ? '' : ' — ماتسجّلش' }}">{{ $mk ? $attTxt[$mk->status] : '·' }}</span>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
