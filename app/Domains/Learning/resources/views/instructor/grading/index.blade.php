@extends('layouts.instructor-desk')

@section('title', 'التصحيح')

@php
    $fileLinks = function ($sub) {
        $out = [];
        foreach ((array) ($sub->attachments ?? []) as $att) {
            $path = is_string($att) ? $att : ($att['path'] ?? $att['url'] ?? null);
            if (! $path) { continue; }
            $out[] = [
                'url' => str_starts_with($path, 'http') ? $path : url('storage/'.$path),
                'label' => is_array($att) ? ($att['name'] ?? basename($path)) : basename($path),
            ];
        }
        return $out;
    };
    $courseOf = fn ($assignment) => $courseTitles[$assignment->advanced_course_id ?? $assignment->course_id] ?? '';
@endphp

@section('content')
<div class="dk-h1row">
    <h1>التصحيح</h1>
    <span class="dk-sub1">{{ $pending->count() }} تسليم مستني · الأقدم الأول</span>
    <div class="dk-acts">
        <a class="dk-btn dk-ghost" href="{{ route('instructor.assignments.index') }}">كل الواجبات</a>
    </div>
</div>

@if($assignments->count() > 1 || $assignmentId)
<nav class="dk-seg" aria-label="فلترة بالواجب">
    <a href="{{ route('instructor.grading.index') }}" class="{{ ! $assignmentId ? 'is-on' : '' }}">الكل <b>{{ $assignments->sum('pending_count') }}</b></a>
    @foreach($assignments as $a)
        <a href="{{ route('instructor.grading.index', ['assignment' => $a->id]) }}" class="{{ (int) $assignmentId === (int) $a->id ? 'is-on' : '' }}">{{ $a->title }} <b>{{ $a->pending_count }}</b></a>
    @endforeach
</nav>
@endif

<div class="dk-grid" style="grid-template-columns:minmax(0,1fr) 320px">
    <div class="dk-gq">
        @forelse($pending as $sub)
            @php
                $a = $sub->assignment;
                $at = $sub->submitted_at ?? $sub->created_at;
                $late = $a && $a->due_date && $at && $at->gt($a->due_date);
                $files = $fileLinks($sub);
            @endphp
            <article class="dk-gitem" id="sub-{{ $sub->id }}">
                <div class="dk-ginfo">
                    <h3>{{ $sub->student->name ?? 'طالب' }}</h3>
                    <span class="dk-sub">{{ $a->title ?? 'واجب' }}@if($courseOf($a)) · {{ $courseOf($a) }}@endif</span>
                    <span class="dk-sub">
                        سلّم {{ $at?->locale('ar')->diffForHumans() }}
                        @if($late) · <span class="dk-st dk-warn">متأخر</span>@endif
                    </span>
                    @if(filled($sub->content))
                        <div class="dk-gtext">{{ \Illuminate\Support\Str::limit(strip_tags((string) $sub->content), 1200) }}</div>
                    @endif
                    @if(count($files))
                        <div class="dk-files">
                            @foreach($files as $f)
                                <a href="{{ $f['url'] }}" target="_blank" rel="noopener"><i class="fas fa-paperclip"></i>{{ $f['label'] }}</a>
                            @endforeach
                        </div>
                    @endif
                    @if(! filled($sub->content) && ! count($files))
                        <div class="dk-gtext dk-dim">مفيش نص ولا ملفات في التسليم ده.</div>
                    @endif
                </div>
                <form class="dk-gform" method="POST" action="{{ route('instructor.assignments.grade', [$a, $sub]) }}">
                    @csrf
                    <div class="dk-row">
                        <label for="score-{{ $sub->id }}">الدرجة</label>
                        <input id="score-{{ $sub->id }}" type="number" name="score" min="0" max="{{ (int) ($a->max_score ?? 100) }}" value="{{ old('score', $sub->score) }}" required>
                        <span class="dk-dim">من {{ (int) ($a->max_score ?? 100) }}</span>
                    </div>
                    <label for="fb-{{ $sub->id }}">ملاحظة للطالب <span class="dk-dim" style="font-weight:400">(اختياري)</span></label>
                    <textarea id="fb-{{ $sub->id }}" name="feedback" placeholder="إيه اللي عمله كويس، وإيه يحسّنه">{{ old('feedback', $sub->feedback) }}</textarea>
                    <div class="dk-row">
                        <button type="submit" name="status" value="graded" class="dk-btn dk-teal"><i class="fas fa-check"></i> حفظ الدرجة</button>
                        <button type="submit" name="status" value="returned" class="dk-btn dk-ghost" formnovalidate>إرجاع للتعديل</button>
                    </div>
                </form>
            </article>
        @empty
            <section class="dk-card"><div class="dk-empty" style="text-align:center;padding:40px 16px">
                <span class="dk-chip dk-c-good" style="width:44px;height:44px;font-size:20px"><i class="fas fa-check"></i></span>
                <p style="margin:10px 0 0;font-weight:700;color:var(--dk-ink)">مفيش تسليمات مستنية تصحيح.</p>
            </div></section>
        @endforelse
    </div>

    <aside class="dk-stack">
        <section class="dk-card">
            <div class="dk-dh"><span class="dk-chip dk-c-good"><i class="fas fa-clock-rotate-left"></i></span><h2>آخر اللي صحّحته</h2></div>
            @if($recent->isEmpty())
                <div class="dk-empty">لسه ماصحّحتش حاجة.</div>
            @else
                <ul class="dk-tasks">
                    @foreach($recent as $r)
                        <li class="dk-task" style="grid-template-columns:minmax(0,1fr) auto">
                            <span><span class="dk-t-title">{{ $r->student->name ?? 'طالب' }}</span><span class="dk-t-meta">{{ $r->assignment->title ?? '' }} · {{ $r->graded_at?->locale('ar')->diffForHumans() }}</span></span>
                            <span class="dk-st {{ $r->status === 'returned' ? 'dk-warn' : 'dk-good' }}">{{ $r->status === 'returned' ? 'اترجع' : ((int) $r->score.' / '.(int) ($r->assignment->max_score ?? 100)) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </aside>
</div>
@endsection
