@extends('layouts.instructor-desk')

@section('title', $group->name)

@php
    $C = \Illuminate\Support\Carbon::class;
    $warnPill = fn ($w) => $w ? '<span class="dk-st '.($w->level === 'at_risk' ? 'dk-bad' : ($w->level === 'warning' ? 'dk-warn' : 'dk-info')).'">'.e($w->label()).'</span>' : '<span class="dk-dim">—</span>';
    $scoreClass = fn ($s) => $s < 50 ? 'is-bad' : ($s < 70 ? 'is-warn' : 'is-good');
    $base = (int) $policy['base_points'];
    $statusLabels = ['scheduled' => ['مجدولة', 'dk-info'], 'completed' => ['اتعملت', 'dk-good'], 'cancelled' => ['ملغية', 'dk-mute']];
@endphp

@section('content')
@include('offline::instructor.cohorts.partials.head', ['active' => $tab])

@if($errors->any())<div class="dk-alert dk-err" style="margin-bottom:14px">{{ $errors->first() }}</div>@endif

{{-- ============================ نظرة عامة ============================ --}}
@if($tab === 'overview')
    @php
        $toMark = $sessions->where('needs_marking', true)->sortBy('ends_at');
        $lowest = $metrics->sortBy('score')->take(5)->filter(fn ($m) => $m['score'] < $base);
        $teamRank = $teams->map(function ($t) use ($metrics) {
            $ms = $metrics->filter(fn ($m) => $m['team'] && $m['team']->id === $t->id);
            return ['team' => $t, 'avg' => $ms->count() ? round($ms->avg('score')) : null, 'att' => $ms->count() ? round($ms->avg(fn ($m) => $m['attendance_rate'] ?? 100)) : null, 'n' => $ms->count()];
        })->sortByDesc('avg')->values();
    @endphp
    <div class="dk-grid">
        <div class="dk-stack">
            <section class="dk-card">
                <div class="dk-dh">
                    <span class="dk-chip dk-c-bad"><i class="fas fa-inbox"></i></span>
                    <h2>مستني منك<small>الحضور الأول، بعدين التصحيح والإنذارات</small></h2>
                </div>
                @if($toMark->isEmpty() && ! $pendingGrading && $openWarnings->isEmpty())
                    <div class="dk-empty">مفيش حاجة مستنياك في الجروب ده.</div>
                @else
                    <ul class="dk-tasks">
                        @foreach($toMark as $s)
                            <li class="dk-task">
                                <span class="dk-chip dk-c-bad"><i class="fas fa-user-check"></i></span>
                                <span><span class="dk-t-title">سجّل حضور سيشن {{ $C::parse($s->session_date)->locale('ar')->translatedFormat('l j F') }}</span>
                                    <span class="dk-t-meta">خلصت {{ $s->ends_at->locale('ar')->diffForHumans() }} · {{ $s->student_count }} طالب</span></span>
                                <span class="dk-t-acts"><a class="dk-btn dk-sm dk-teal" href="{{ route('instructor.cohorts.attendance', [$group, $s]) }}">سجّل</a></span>
                            </li>
                        @endforeach
                        @if($pendingGrading)
                            <li class="dk-task">
                                <span class="dk-chip dk-c-warn"><i class="fas fa-check-double"></i></span>
                                <span><span class="dk-t-title">{{ $pendingGrading }} تسليم مستني تصحيح</span><span class="dk-t-meta">من المهام الفردية ومهام الفرق</span></span>
                                <span class="dk-t-acts"><a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.cohorts.show', [$group, 'tab' => 'tasks']) }}">المهام</a></span>
                            </li>
                        @endif
                        @foreach($openWarnings->take(6) as $w)
                            <li class="dk-task">
                                <span class="dk-chip {{ $w->level === 'at_risk' ? 'dk-c-bad' : 'dk-c-warn' }}"><i class="fas fa-triangle-exclamation"></i></span>
                                <span><span class="dk-t-title">{{ $w->label() }}: {{ $w->student->name ?? '' }}</span><span class="dk-t-meta">{{ $w->reason }} · {{ $w->created_at->locale('ar')->diffForHumans() }}</span></span>
                                <span class="dk-t-acts"><a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.cohorts.students.show', [$group, $w->student_id]) }}">الملف</a></span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="dk-card">
                <div class="dk-dh">
                    <span class="dk-chip dk-c-warn"><i class="fas fa-arrow-trend-down"></i></span>
                    <h2>أقل التزام<small>الطلاب اللي نقاطهم نزلت</small></h2>
                    <a href="{{ route('instructor.cohorts.show', [$group, 'tab' => 'students']) }}">كل الطلاب</a>
                </div>
                @if($lowest->isEmpty())
                    <div class="dk-empty">كل الطلاب لسه على {{ $base }} نقطة.</div>
                @else
                    <ul class="dk-tasks">
                        @foreach($lowest as $m)
                            <li class="dk-task" style="grid-template-columns:minmax(0,1fr) 160px auto">
                                <span><a class="dk-rl" href="{{ route('instructor.cohorts.students.show', [$group, $m['student']->id]) }}">{{ $m['student']->name }}</a>
                                    <span class="dk-t-meta">{{ $m['absent'] }} غياب · {{ $m['tasks_missed'] }} مهمة ماتسلّمتش</span></span>
                                <span class="dk-meter {{ $scoreClass($m['score']) }}"><i style="width:{{ max(0, min(100, $m['score'])) }}%"></i></span>
                                <b class="dk-num">{{ $m['score'] }}</b>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <aside class="dk-stack">
            <section class="dk-card">
                <div class="dk-dh"><span class="dk-chip"><i class="fas fa-ranking-star"></i></span><h2>ترتيب الفرق<small>متوسط نقاط الالتزام</small></h2>
                    <a href="{{ route('instructor.cohorts.show', [$group, 'tab' => 'teams']) }}">الفرق</a></div>
                @if($teamRank->isEmpty())
                    <div class="dk-empty">لسه مفيش فرق. <a class="dk-rl" href="{{ route('instructor.cohorts.show', [$group, 'tab' => 'teams']) }}">قسّم الطلاب</a></div>
                @else
                    <ul class="dk-tasks">
                        @foreach($teamRank as $i => $r)
                            <li class="dk-task">
                                <span class="dk-rank" style="--c:{{ $r['team']->color ?? '#0F7C8C' }}">{{ $i + 1 }}</span>
                                <span><span class="dk-t-title">{{ $r['team']->name }}</span><span class="dk-t-meta">{{ $r['n'] }} عضو · القائد: {{ $r['team']->leader->name ?? 'لسه ماتحددش' }}</span></span>
                                <b class="dk-num">{{ $r['avg'] ?? '—' }}</b>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <section class="dk-card">
                <div class="dk-dh"><span class="dk-chip dk-c-blue"><i class="fas fa-scale-balanced"></i></span><h2>قواعد الالتزام<small>بتتطبّق أوتوماتيك</small></h2></div>
                @include('offline::instructor.cohorts.partials.policy', ['policy' => $policy])
            </section>
        </aside>
    </div>

{{-- ============================ الطلاب ============================ --}}
@elseif($tab === 'students')
    <div class="dk-filters" style="justify-content:space-between">
        <span class="dk-dim" style="font-size:13px">{{ $metrics->count() }} طالب · الترتيب بالأقل التزاماً</span>
        <a class="dk-btn dk-ghost dk-sm" href="{{ route('instructor.cohorts.export', $group) }}"><i class="fas fa-file-excel"></i> Excel</a>
    </div>
    <div class="dk-lv"><div class="dk-tw"><table class="dk-tbl" data-cohort-students>
        <thead><tr><th>الطالب</th><th>النوع</th><th>الفريق</th><th>الحضور</th><th>غياب</th><th>مهام فاتت</th><th>النقاط</th><th>الإنذار</th><th></th></tr></thead>
        <tbody>
        @forelse($metrics->sortBy('score') as $m)
            <tr>
                <td><a class="dk-rl" href="{{ route('instructor.cohorts.students.show', [$group, $m['student']->id]) }}">{{ $m['student']->name }}</a><span class="dk-sub">{{ $m['student']->email }}</span></td>
                <td>{!! $m['channel'] === 'online' ? '<span class="dk-st dk-info">أونلاين</span>' : '<span class="dk-st dk-mute">حضوري</span>' !!}</td>
                <td>@if($m['team'])<span class="dk-teamtag" style="--c:{{ $m['team']->color ?? '#0F7C8C' }}">{{ $m['team']->name }}</span>@else<span class="dk-dim">—</span>@endif</td>
                <td class="dk-num">{{ $m['attendance_rate'] === null ? '—' : $m['attendance_rate'].'%' }}<span class="dk-sub">{{ $m['present'] + $m['late'] }} من {{ $m['held'] }}</span></td>
                <td class="dk-num">{!! $m['absent'] ? '<span class="dk-st dk-bad">'.$m['absent'].'</span>' : '<span class="dk-dim">0</span>' !!}</td>
                <td class="dk-num">{!! $m['tasks_missed'] ? '<span class="dk-st dk-warn">'.$m['tasks_missed'].'</span>' : '<span class="dk-dim">0</span>' !!}</td>
                <td style="min-width:130px"><span class="dk-meter {{ $scoreClass($m['score']) }}"><i style="width:{{ max(0, min(100, $m['score'])) }}%"></i></span><span class="dk-sub dk-num">{{ $m['score'] }} نقطة</span></td>
                <td>{!! $warnPill($m['warning']) !!}</td>
                <td style="text-align:left"><a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.cohorts.students.show', [$group, $m['student']->id]) }}">الملف</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="dk-empty">مفيش طلاب نشطين في الجروب ده.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>

{{-- ============================ الفرق ============================ --}}
@elseif($tab === 'teams')
    <div class="dk-grid" style="grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)">
        <div class="dk-stack">
            @if($teams->isEmpty())
                <section class="dk-card"><div class="dk-curr-empty" style="display:flex;flex-direction:column;align-items:center;gap:8px;text-align:center;padding:30px 20px">
                    <span class="dk-chip" style="width:46px;height:46px;font-size:20px"><i class="fas fa-people-group"></i></span>
                    <b style="font-size:16px">لسه مفيش فرق</b>
                    <span class="dk-dim" style="font-size:13px;max-width:420px">قسّم الطلاب أوتوماتيك (بيخلط الحضوري والأونلاين في كل فريق)، أو اعمل الفرق بنفسك ووزّع عليها.</span>
                </div></section>
            @else
                <div class="dk-teams">
                    @foreach($teams as $t)
                        <section class="dk-team" style="--c:{{ $t->color ?? '#0F7C8C' }}" data-team="{{ $t->id }}">
                            <form method="POST" action="{{ route('instructor.cohorts.teams.update', [$group, $t]) }}" class="dk-team-h">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $t->name }}" maxlength="120" aria-label="اسم الفريق" required>
                                <label class="dk-team-lead"><i class="fas fa-crown"></i>
                                    <select name="leader_id" aria-label="قائد الفريق" onchange="this.form.submit()">
                                        <option value="">اختار القائد…</option>
                                        @foreach($t->members as $mem)<option value="{{ $mem->id }}" @selected((int) $t->leader_id === (int) $mem->id)>{{ $mem->name }}</option>@endforeach
                                    </select>
                                </label>
                                <button type="submit" class="dk-btn dk-sm dk-ghost" title="حفظ الاسم"><i class="fas fa-check"></i></button>
                            </form>
                            <ul>
                                @forelse($t->members as $mem)
                                    @php $mm = $metrics->first(fn ($m) => (int) $m['student']->id === (int) $mem->id); @endphp
                                    <li>
                                        @if((int) $t->leader_id === (int) $mem->id)<i class="fas fa-crown dk-lead-ico" title="القائد"></i>@endif
                                        <span>{{ $mem->name }}</span>
                                        @if($mm){!! $mm['channel'] === 'online' ? '<span class="dk-st dk-info">أونلاين</span>' : '<span class="dk-st dk-mute">حضوري</span>' !!}@endif
                                    </li>
                                @empty
                                    <li class="dk-dim">مفيش أعضاء. وزّع من الجدول.</li>
                                @endforelse
                            </ul>
                            @if(! $t->leader_id && $t->members->count())<div class="dk-team-warn"><i class="fas fa-circle-exclamation"></i> الفريق مالوش قائد، ومحدش هيقدر يسلّم مهام الفريق.</div>@endif
                            <form method="POST" action="{{ route('instructor.cohorts.teams.destroy', [$group, $t]) }}" onsubmit="return confirm('تمسح {{ e($t->name) }}؟ أعضاؤه هيبقوا من غير فريق.')" class="dk-team-del">
                                @csrf @method('DELETE')
                                <button type="submit" class="dk-linkbtn" style="color:var(--dk-bad)"><i class="fas fa-trash"></i> مسح الفريق</button>
                            </form>
                        </section>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('instructor.cohorts.teams.assign', $group) }}" class="dk-card">
                    @csrf
                    <div class="dk-dh"><span class="dk-chip"><i class="fas fa-shuffle"></i></span><h2>توزيع الطلاب<small>كل طالب في فريق واحد</small></h2>
                        <button type="submit" class="dk-btn dk-sm dk-teal">حفظ التوزيع</button></div>
                    <div class="dk-tw"><table class="dk-tbl">
                        <thead><tr><th>الطالب</th><th>النوع</th><th>الفريق</th></tr></thead>
                        <tbody>
                        @foreach($metrics as $m)
                            <tr>
                                <td>{{ $m['student']->name }}</td>
                                <td>{!! $m['channel'] === 'online' ? '<span class="dk-st dk-info">أونلاين</span>' : '<span class="dk-st dk-mute">حضوري</span>' !!}</td>
                                <td><select name="team[{{ $m['student']->id }}]" class="dk-select">
                                    <option value="">— من غير فريق —</option>
                                    @foreach($teams as $t)<option value="{{ $t->id }}" @selected($m['team'] && $m['team']->id === $t->id)>{{ $t->name }}</option>@endforeach
                                </select></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </form>
            @endif
        </div>

        <aside class="dk-stack">
            <section class="dk-card">
                <div class="dk-dh"><span class="dk-chip dk-c-blue"><i class="fas fa-wand-magic-sparkles"></i></span><h2>تقسيم أوتوماتيك<small>بيستبدل التوزيع الحالي</small></h2></div>
                <form method="POST" action="{{ route('instructor.cohorts.teams.auto', $group) }}" class="dk-form" @if($teams->isNotEmpty()) onsubmit="return confirm('التقسيم هيستبدل توزيع الطلاب الحالي. تكمّل؟')" @endif>
                    @csrf
                    <div class="dk-field">
                        <label for="auto-count">عدد الفرق</label>
                        <input id="auto-count" type="text" inputmode="numeric" name="count" value="{{ max(1, $teams->count() ?: (int) ceil(max(1, $metrics->count()) / 5)) }}" required>
                        <small>{{ $metrics->count() }} طالب · كل فريق هياخد من الحضوري والأونلاين بالتناوب.</small>
                    </div>
                    <button type="submit" class="dk-btn dk-teal"><i class="fas fa-shuffle"></i> قسّم</button>
                </form>
            </section>
            <section class="dk-card">
                <div class="dk-dh"><span class="dk-chip"><i class="fas fa-plus"></i></span><h2>فريق جديد</h2></div>
                <form method="POST" action="{{ route('instructor.cohorts.teams.store', $group) }}" class="dk-form">
                    @csrf
                    <div class="dk-field"><label for="team-name">اسم الفريق</label><input id="team-name" type="text" name="name" maxlength="120" required placeholder="مثلاً: فريق البيانات"></div>
                    <button type="submit" class="dk-btn dk-ghost"><i class="fas fa-plus"></i> اعمل الفريق</button>
                </form>
            </section>
            <section class="dk-card"><div class="dk-empty"><b style="color:var(--dk-ink)">القائد</b> هو اللي بيسلّم مهمة الفريق باسمهم، والدرجة بتنزل لكل الأعضاء. لو عضو ماشاركش، علّم عليه وقت التصحيح.</div></section>
        </aside>
    </div>

{{-- ============================ السيشنات والحضور ============================ --}}
@elseif($tab === 'sessions')
    <div class="dk-lv" style="border-radius:10px"><div class="dk-tw"><table class="dk-tbl">
        <thead><tr><th>السيشن</th><th>الميعاد</th><th>الحالة</th><th>الحضور</th><th></th></tr></thead>
        <tbody>
        @forelse($sessions as $s)
            @php [$stLabel, $stClass] = $statusLabels[($s->is_held && $s->status === 'scheduled') ? 'completed' : $s->status] ?? [$s->status, 'dk-mute']; $canMark = $s->status !== 'cancelled' && $C::parse($s->session_date)->lte(today()); @endphp
            <tr @if($s->needs_marking) class="dk-row-alert" @endif>
                <td><b>{{ $s->title ?: 'سيشن' }}</b><span class="dk-sub">{{ $C::parse($s->session_date)->locale('ar')->translatedFormat('l j F Y') }}</span></td>
                <td class="dk-num">{{ $s->start_time ? substr($s->start_time, 0, 5) : '—' }}{{ $s->end_time ? ' – '.substr($s->end_time, 0, 5) : '' }}</td>
                <td><span class="dk-st {{ $stClass }}">{{ $stLabel }}</span></td>
                <td>
                    @if($s->status === 'cancelled')<span class="dk-dim">—</span>
                    @elseif($s->needs_marking)<span class="dk-st dk-bad">ماتسجّلش</span>
                    @elseif($s->marked_count)<span class="dk-st {{ $s->marked_count >= $s->student_count ? 'dk-good' : 'dk-warn' }}">{{ $s->marked_count }} من {{ $s->student_count }}</span>
                    @else<span class="dk-dim">لسه</span>@endif
                </td>
                <td style="text-align:left">@if($canMark)<a class="dk-btn dk-sm {{ $s->needs_marking ? 'dk-teal' : 'dk-ghost' }}" href="{{ route('instructor.cohorts.attendance', [$group, $s]) }}">{{ $s->marked_count ? 'عدّل الحضور' : 'سجّل الحضور' }}</a>@endif</td>
            </tr>
        @empty
            <tr><td colspan="5" class="dk-empty">مفيش سيشنات متجدولة للجروب ده. الإدارة هي اللي بتجدول السيشنات.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>

{{-- ============================ المهام ============================ --}}
@elseif($tab === 'tasks')
    <div class="dk-filters" style="justify-content:space-between;border-radius:10px 10px 0 0">
        <span class="dk-dim" style="font-size:13px">{{ $tasks->count() }} مهمة</span>
        <span style="display:flex;gap:8px">
            <a class="dk-btn dk-sm dk-teal" href="{{ route('instructor.cohorts.tasks.create', [$group, 'mode' => 'individual']) }}"><i class="fas fa-user"></i> مهمة فردية</a>
            <a class="dk-btn dk-sm dk-teal" href="{{ route('instructor.cohorts.tasks.create', [$group, 'mode' => 'team']) }}"><i class="fas fa-people-group"></i> مهمة فريق</a>
        </span>
    </div>
    <div class="dk-lv"><div class="dk-tw"><table class="dk-tbl">
        <thead><tr><th>المهمة</th><th>النوع</th><th>آخر ميعاد</th><th>الحالة</th><th>التسليمات</th><th></th></tr></thead>
        <tbody>
        @forelse($tasks as $t)
            @php
                $subs = \App\Domains\Offline\Models\OfflineActivitySubmission::where('activity_id', $t->id)->get(['status', 'graded_at']);
                $expected = $t->isTeamTask() ? max(1, $teams->count()) : $metrics->count();
                $due = $t->due_date ? $C::parse($t->due_date)->endOfDay() : null;
            @endphp
            <tr>
                <td><a class="dk-rl" href="{{ route('instructor.cohorts.tasks.show', [$group, $t]) }}">{{ $t->title }}</a>
                    <span class="dk-sub">{!! $t->isTeamTask() ? '<span class="dk-st dk-info"><i class="fas fa-people-group"></i> فريق</span>' : '<span class="dk-st dk-mute"><i class="fas fa-user"></i> فردية</span>' !!}</span></td>
                <td>{{ $taskTypes[$t->type] ?? $t->type }}</td>
                <td class="dk-num">{{ $due ? $due->format('Y-m-d') : '—' }}@if($due && $due->isPast() && $t->status === 'published')<span class="dk-sub">خلص</span>@endif</td>
                <td>{!! match ($t->status) { 'published' => '<span class="dk-st dk-good">منشورة</span>', 'draft' => '<span class="dk-st dk-mute">مسودة</span>', 'completed' => '<span class="dk-st dk-info">اتقفلت</span>', default => '<span class="dk-st dk-mute">'.e($t->status).'</span>' } !!}</td>
                <td class="dk-num">{{ $subs->whereIn('status', ['submitted', 'graded', 'returned'])->count() }} من {{ $expected }}
                    @if($n = $subs->where('status', 'submitted')->whereNull('graded_at')->count())<span class="dk-sub"><span class="dk-st dk-bad">{{ $n }} مستني تصحيح</span></span>@endif</td>
                <td style="text-align:left"><a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.cohorts.tasks.show', [$group, $t]) }}">افتح</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="dk-empty">لسه مفيش مهام. نزّل مهمة فردية أو مهمة فريق.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>

{{-- ============================ التقارير ============================ --}}
@else
    @php
        $held = $sessions->where('is_held', true)->values();
        $marksAll = \App\Domains\Offline\Models\OfflineAttendance::whereIn('offline_group_session_id', $held->pluck('id'))->get()
            ->groupBy('student_id')->map(fn ($rows) => $rows->keyBy('offline_group_session_id'));
        $cell = ['present' => ['ح', 'p'], 'late' => ['ت', 'l'], 'absent' => ['غ', 'a'], 'excused' => ['ع', 'e']];
        $avgAtt = $metrics->filter(fn ($m) => $m['attendance_rate'] !== null)->avg('attendance_rate');
    @endphp
    <div class="dk-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
        <div class="dk-kpi"><span class="dk-chip dk-c-blue"><i class="fas fa-user-check"></i></span><span><b class="dk-num">{{ $avgAtt === null ? '—' : round($avgAtt).'%' }}</b><span>متوسط الحضور</span></span></div>
        <div class="dk-kpi"><span class="dk-chip dk-c-good"><i class="fas fa-star"></i></span><span><b class="dk-num">{{ $metrics->count() ? round($metrics->avg('score')) : '—' }}</b><span>متوسط النقاط</span></span></div>
        <div class="dk-kpi"><span class="dk-chip dk-c-bad"><i class="fas fa-user-xmark"></i></span><span><b class="dk-num">{{ $metrics->sum('absent') }}</b><span>إجمالي الغياب</span></span></div>
        <div class="dk-kpi"><span class="dk-chip dk-c-warn"><i class="fas fa-file-circle-xmark"></i></span><span><b class="dk-num">{{ $metrics->sum('tasks_missed') }}</b><span>مهام فاتت</span></span></div>
    </div>
    <section class="dk-card">
        <div class="dk-dh"><span class="dk-chip"><i class="fas fa-table-cells"></i></span><h2>جدول الحضور<small>ح حاضر · ت متأخر · غ غايب · ع بعذر</small></h2>
            <a href="{{ route('instructor.cohorts.export', $group) }}"><i class="fas fa-file-excel"></i> تصدير Excel</a></div>
        @if($held->isEmpty() || $metrics->isEmpty())
            <div class="dk-empty">لسه مفيش سيشنات اتعملت.</div>
        @else
            <div class="dk-tw"><table class="dk-tbl dk-matrix">
                <thead><tr><th>الطالب</th>@foreach($held as $s)<th title="{{ $s->title }}">{{ $C::parse($s->session_date)->format('d/m') }}</th>@endforeach<th>النسبة</th></tr></thead>
                <tbody>
                @foreach($metrics as $m)
                    <tr>
                        <td><a class="dk-rl" href="{{ route('instructor.cohorts.students.show', [$group, $m['student']->id]) }}">{{ $m['student']->name }}</a></td>
                        @foreach($held as $s)
                            @php $st = optional($marksAll[$m['student']->id][$s->id] ?? null)->status; @endphp
                            <td class="dk-mx {{ $st ? 'dk-mx-'.$cell[$st][1] : '' }}">{{ $st ? $cell[$st][0] : '·' }}</td>
                        @endforeach
                        <td class="dk-num"><b>{{ $m['attendance_rate'] === null ? '—' : $m['attendance_rate'].'%' }}</b></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
@endif
@endsection
