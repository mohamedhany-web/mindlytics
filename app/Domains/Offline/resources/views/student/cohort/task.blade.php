@extends('layouts.student-dashboard')

@section('title', $task->title)

@php
    $me = auth()->user();
    $isLeader = $team && (int) $team->leader_id === (int) $me->id;
@endphp

@push('styles')
@include('offline::student.cohort.partials.styles')
@endpush

@section('content')
<div class="scx" data-student-task="{{ $task->id }}">
    <a href="{{ route('student.cohort.show', $group) }}#tasks" class="sp-link" style="font-weight:800;font-size:13px"><i class="fas fa-arrow-right"></i> التزامي وفريقي</a>

    <section class="scx-card">
        <div class="scx-ch">
            <span class="scx-bub" style="background:{{ $isTeam ? 'var(--sp-lilac)' : 'var(--sp-sky)' }}"><i class="fas {{ $isTeam ? 'fa-people-group' : 'fa-user' }}"></i></span>
            <h2>{{ $task->title }}<small>{{ $isTeam ? 'مهمة فريق: '.$team->name : 'مهمة فردية' }} · آخر ميعاد {{ $due ? $due->locale('ar')->translatedFormat('l j F') : '—' }} · من {{ (int) $task->max_score }}</small></h2>
        </div>
        @if($task->description)<div class="scx-body">{{ $task->description }}</div>@endif
        @if($task->instructions)<div class="scx-note"><b>تعليمات التسليم:</b> {{ $task->instructions }}</div>@endif
        @if($isTeam)
            <div class="scx-note">{{ $isLeader ? 'إنت القائد: التسليم هنا باسم الفريق كله، وأعضاء فريقك هيوصلهم إشعار.' : 'القائد '.($team->leader->name ?? '—').' هو اللي بيسلّم المهمة دي باسم الفريق. اتفقوا على الشغل وابعتله جزءك.' }}</div>
        @endif
    </section>

    @if($errors->any())<div class="scx-warn warning" style="margin:0">{{ $errors->first() }}</div>@endif

    @if($sub && $sub->submitted_at)
        <section class="scx-card">
            <div class="scx-ch"><span class="scx-bub" style="background:var(--sp-mint)"><i class="fas fa-inbox"></i></span>
                <h2>{{ $isTeam ? 'تسليم الفريق' : 'تسليمك' }}<small>{{ $sub->submitted_at->locale('ar')->diffForHumans() }}@if($isTeam && $sub->student) · سلّمه {{ $sub->student->name }}@endif</small></h2>
                <span class="scx-pill {{ $sub->status === 'graded' ? 'scx-p-ok' : ($sub->status === 'returned' ? 'scx-p-wait' : 'scx-p-info') }}">{{ $sub->status === 'graded' ? 'اتصحّحت' : ($sub->status === 'returned' ? 'اترجعت للتعديل' : 'مستنية تصحيح') }}</span>
            </div>
            @if(filled($sub->submission_content))<div class="scx-body">{{ $sub->submission_content }}</div>@endif
            @if($sub->attachments)
                <div class="scx-list">@foreach($sub->attachments as $f)<a class="scx-row" style="grid-template-columns:auto minmax(0,1fr)" href="{{ offline_activity_submission_file_url($f) }}" target="_blank" rel="noopener"><i class="fas fa-paperclip"></i><b>{{ $f['name'] ?? 'ملف' }}</b></a>@endforeach</div>
            @endif
            @if($sub->status === 'graded')
                <div class="scx-note" style="background:var(--sp-mint);color:var(--sp-accent-text)">
                    @if($isTeam && $sub->memberExcluded((int) $me->id))
                        المدرّب علّم إنك ماشاركتش في المهمة دي، فمش هتاخد درجة الفريق.
                    @else
                        <b style="font-size:20px">{{ (float) $sub->score }}</b> من {{ (int) $task->max_score }}
                    @endif
                    @if($sub->feedback)<br>{{ $sub->feedback }}@endif
                </div>
            @elseif($sub->status === 'returned' && $sub->feedback)
                <div class="scx-note">ملاحظة المدرّب: {{ $sub->feedback }}</div>
            @endif
        </section>
    @endif

    @if($canSubmit)
        <section class="scx-card">
            <div class="scx-ch"><span class="scx-bub" style="background:var(--sp-amber-soft)"><i class="fas fa-paper-plane"></i></span><h2>{{ $sub && $sub->submitted_at ? 'عدّل التسليم' : ($isTeam ? 'سلّم باسم الفريق' : 'سلّم المهمة') }}</h2></div>
            <form method="POST" action="{{ route('student.cohort.tasks.submit', [$group, $task]) }}" enctype="multipart/form-data" class="scx-form">
                @csrf
                <textarea name="submission_content" placeholder="اكتب الإجابة أو حط لينك الشغل">{{ old('submission_content', optional($sub)->submission_content) }}</textarea>
                <label style="font-size:13px;font-weight:700">ملفات <span style="color:var(--sp-muted);font-weight:600">(اختياري، لحد 20 ميجا للملف)</span>
                    <input type="file" name="attachments[]" multiple></label>
                <div><button type="submit" class="scx-btn"><i class="fas fa-paper-plane"></i> {{ $isTeam ? 'سلّم باسم الفريق' : 'سلّم' }}</button></div>
                @if($due && $due->isPast())<span style="font-size:12px;color:#a3261b;font-weight:700">الميعاد عدّى: التسليم دلوقتي هيتحسب متأخر.</span>@endif
            </form>
        </section>
    @elseif(! ($sub && $sub->submitted_at) && $isTeam && ! $isLeader)
        <div class="scx-note" style="margin:0">لسه الفريق ماسلّمش. التسليم من عند القائد.</div>
    @endif
</div>
@endsection
