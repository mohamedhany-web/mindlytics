{{-- رأس ملف الدفعة: مشترك بين كل صفحات الجروب. المتغيرات: $group, $active, $metrics (اختياري), $sessions (اختياري) --}}
@php
    $metrics = $metrics ?? app(\App\Domains\Offline\Services\CohortService::class)->studentMetrics($group);
    $sessions = $sessions ?? app(\App\Domains\Offline\Services\CohortService::class)->sessionsWithMarking($group);
    $online = $metrics->where('channel', 'online')->count();
    $offline = $metrics->count() - $online;
    $needs = $sessions->where('needs_marking', true)->count();
    $risk = $metrics->filter(fn ($m) => $m['warning'] && in_array($m['warning']->level, ['warning', 'at_risk'], true))->count();
    $next = $sessions->first(fn ($s) => ! $s->is_held && $s->status !== 'cancelled');
    $tabs = [
        'overview' => ['نظرة عامة', 'fa-gauge'],
        'students' => ['الطلاب', 'fa-user-graduate'],
        'teams' => ['الفرق', 'fa-people-group'],
        'sessions' => ['السيشنات والحضور', 'fa-user-check'],
        'tasks' => ['المهام', 'fa-list-check'],
        'reports' => ['التقارير', 'fa-chart-column'],
    ];
@endphp
<header class="dk-rec" data-cohort-record="{{ $group->id }}">
    <div class="dk-rec-top">
        <div class="dk-rec-id">
            <nav class="dk-crumbs"><a href="{{ route('instructor.cohorts.index') }}">الدفعات</a><span>/</span><span>{{ $group->course->title ?? '' }}</span></nav>
            <h1>{{ $group->name }}</h1>
            <div class="dk-rec-tags">
                {!! $group->status === 'active' ? '<span class="dk-st dk-good">شغّالة</span>' : '<span class="dk-st dk-mute">'.e($group->status).'</span>' !!}
                <span class="dk-st dk-mute"><i class="fas fa-building"></i> {{ $offline }} حضوري</span>
                <span class="dk-st dk-info"><i class="fas fa-wifi"></i> {{ $online }} أونلاين</span>
                @if($group->class_time)<span class="dk-st dk-mute"><i class="fas fa-clock"></i> {{ substr((string) $group->class_time, 0, 5) }}</span>@endif
            </div>
        </div>
        <div class="dk-rec-acts">
            @if($needs)
                @php $first = $sessions->where('needs_marking', true)->sortBy('ends_at')->first(); @endphp
                <a class="dk-btn dk-teal" href="{{ route('instructor.cohorts.attendance', [$group, $first]) }}"><i class="fas fa-user-check"></i> سجّل الحضور</a>
            @endif
            <a class="dk-btn {{ $needs ? 'dk-ghost' : 'dk-teal' }}" href="{{ route('instructor.cohorts.tasks.create', $group) }}"><i class="fas fa-plus"></i> مهمة</a>
        </div>
    </div>
    <div class="dk-rec-facts">
        <div class="dk-fact"><b class="dk-num">{{ $metrics->count() }}</b><span>طالب نشط</span></div>
        <div class="dk-fact"><b class="dk-num">{{ $group->teams()->count() }}</b><span>فريق</span></div>
        <a class="dk-fact" href="{{ route('instructor.cohorts.show', [$group, 'tab' => 'sessions']) }}"><b class="dk-num {{ $needs ? 'dk-is-bad' : '' }}">{{ $needs }}</b><span>سيشن مستني حضور</span></a>
        <a class="dk-fact" href="{{ route('instructor.cohorts.show', [$group, 'tab' => 'students']) }}"><b class="dk-num {{ $risk ? 'dk-is-bad' : '' }}">{{ $risk }}</b><span>طالب عليه إنذار</span></a>
        <div class="dk-fact"><b>{{ $next ? \Illuminate\Support\Carbon::parse($next->session_date)->locale('ar')->translatedFormat('D j M').($next->start_time ? ' · '.substr($next->start_time, 0, 5) : '') : '—' }}</b><span>السيشن الجاية</span></div>
    </div>
    <nav class="dk-rtabs" aria-label="أقسام الدفعة">
        @foreach($tabs as $key => [$label, $icon])
            <a href="{{ route('instructor.cohorts.show', [$group, 'tab' => $key]) }}" class="{{ $active === $key ? 'is-on' : '' }}" @if($active === $key) aria-current="page" @endif>
                <i class="fas {{ $icon }}"></i>{{ $label }}
                @if($key === 'sessions' && $needs)<span class="dk-dot" title="{{ $needs }} سيشن مستني حضور"></span>@endif
                @if($key === 'students' && $risk)<b>{{ $risk }}</b>@endif
            </a>
        @endforeach
    </nav>
</header>
