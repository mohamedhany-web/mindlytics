@extends('layouts.instructor-desk')

@section('title', $task->title)

@php
    $C = \Illuminate\Support\Carbon::class;
    $stPill = function ($sub, $due) {
        if (! $sub || ! $sub->submitted_at) {
            return $due && $due->isPast() ? '<span class="dk-st dk-bad">ماتسلّمتش</span>' : '<span class="dk-st dk-mute">لسه</span>';
        }
        $late = $due && $sub->submitted_at->gt($due) ? ' <span class="dk-st dk-warn">متأخر</span>' : '';
        return match ($sub->status) {
            'graded' => '<span class="dk-st dk-good">اتصحّحت: '.(float) $sub->score.'</span>',
            'returned' => '<span class="dk-st dk-warn">اترجعت للتعديل</span>',
            default => '<span class="dk-st dk-info">مستنية تصحيح</span>',
        }.$late;
    };
    $submitted = $rows->filter(fn ($r) => $r['sub'] && $r['sub']->submitted_at)->count();
@endphp

@section('content')
@include('offline::instructor.cohorts.partials.head', ['active' => 'tasks'])

<div class="dk-taskhead">
    <div>
        <span class="dk-rec-tags">
            {!! $task->isTeamTask() ? '<span class="dk-st dk-info"><i class="fas fa-people-group"></i> مهمة فريق</span>' : '<span class="dk-st dk-mute"><i class="fas fa-user"></i> مهمة فردية</span>' !!}
            <span class="dk-st dk-mute">{{ $taskTypes[$task->type] ?? $task->type }}</span>
            {!! $task->status === 'published' ? '<span class="dk-st dk-good">منشورة</span>' : '<span class="dk-st dk-mute">'.($task->status === 'draft' ? 'مسودة' : e($task->status)).'</span>' !!}
        </span>
        <h2>{{ $task->title }}</h2>
        <span class="dk-dim">آخر ميعاد {{ $due ? $due->locale('ar')->translatedFormat('l j F') : '—' }} · من {{ (int) $task->max_score }} · سلّم {{ $submitted }} من {{ $rows->count() }}</span>
    </div>
    @if($task->description)<p>{{ $task->description }}</p>@endif
</div>

<div class="dk-gq">
    @forelse($rows as $r)
        @php $sub = $r['sub']; $team = $r['team'] ?? null; $who = $team ? $team->name : ($r['student']->name ?? 'طالب'); @endphp
        <article class="dk-gitem" @if($team) style="--c:{{ $team->color ?? '#0F7C8C' }}" data-team-row="{{ $team->id }}" @endif>
            <div class="dk-ginfo">
                <h3>@if($team)<span class="dk-teamtag" style="--c:{{ $team->color ?? '#0F7C8C' }}">{{ $who }}</span>@else{{ $who }}@endif</h3>
                <span class="dk-sub">{!! $stPill($sub, $due) !!}
                    @if($sub && $sub->submitted_at) · سلّم {{ $sub->submitted_at->locale('ar')->diffForHumans() }}@if($team && $sub->student) بواسطة {{ $sub->student->name }}@endif @endif</span>
                @if($team)
                    <span class="dk-sub">القائد: {{ $team->leader->name ?? 'مش متحدد' }} · {{ $team->members->pluck('name')->join('، ') ?: 'مفيش أعضاء' }}</span>
                @endif
                @if($sub && filled($sub->submission_content))<div class="dk-gtext">{{ \Illuminate\Support\Str::limit($sub->submission_content, 1500) }}</div>@endif
                @if($sub && $sub->attachments)
                    <div class="dk-files">@foreach($sub->attachments as $f)<a href="{{ offline_activity_submission_file_url($f) }}" target="_blank" rel="noopener"><i class="fas fa-paperclip"></i>{{ $f['name'] ?? 'ملف' }}</a>@endforeach</div>
                @endif
            </div>
            @if($sub && $sub->submitted_at)
                <form class="dk-gform" method="POST" action="{{ route('instructor.cohorts.tasks.grade', [$group, $task, $sub]) }}">
                    @csrf
                    <div class="dk-row">
                        <label for="sc-{{ $sub->id }}">الدرجة</label>
                        <input id="sc-{{ $sub->id }}" type="number" name="score" min="0" max="{{ (int) $task->max_score }}" step="0.5" value="{{ $sub->score }}">
                        <span class="dk-dim">من {{ (int) $task->max_score }}</span>
                    </div>
                    @if($team && $team->members->count())
                        <fieldset class="dk-excl">
                            <legend>عضو ماشاركش؟ <span class="dk-dim">(مش هياخد درجة الفريق، وهيتخصم منه {{ abs((int) config('cohort.points.team_excluded')) }})</span></legend>
                            @foreach($team->members as $mem)
                                <label><input type="checkbox" name="excluded[]" value="{{ $mem->id }}" @checked($sub->memberExcluded((int) $mem->id))> {{ $mem->name }}</label>
                            @endforeach
                        </fieldset>
                    @endif
                    <label for="fb-{{ $sub->id }}">ملاحظة</label>
                    <textarea id="fb-{{ $sub->id }}" name="feedback" placeholder="إيه اللي اتعمل كويس، وإيه يتحسّن">{{ $sub->feedback }}</textarea>
                    <div class="dk-row">
                        <button type="submit" name="status" value="graded" class="dk-btn dk-teal"><i class="fas fa-check"></i> حفظ الدرجة</button>
                        <button type="submit" name="status" value="returned" class="dk-btn dk-ghost" formnovalidate>إرجاع للتعديل</button>
                    </div>
                </form>
            @else
                <div class="dk-gform"><span class="dk-dim">{{ $team ? ($team->leader_id ? 'مستني القائد يسلّم.' : 'الفريق مالوش قائد، فمحدش يقدر يسلّم. اختار قائد من تبويب الفرق.') : 'لسه ماسلّمش.' }}</span></div>
            @endif
        </article>
    @empty
        <section class="dk-card"><div class="dk-empty">مفيش طلاب أو فرق في الجروب.</div></section>
    @endforelse
</div>
@endsection
