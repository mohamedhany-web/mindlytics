@extends('layouts.instructor-desk')

@section('title', 'مهمة جديدة')

@section('content')
@include('offline::instructor.cohorts.partials.head', ['active' => 'tasks'])

<form method="POST" action="{{ route('instructor.cohorts.tasks.store', $group) }}" class="dk-grid" style="grid-template-columns:minmax(0,1.5fr) minmax(0,1fr)" data-task-form>
    @csrf
    <div class="dk-stack">
        @if($errors->any())<div class="dk-alert dk-err">{{ $errors->first() }}</div>@endif
        <section class="dk-card">
            <div class="dk-dh"><span class="dk-chip"><i class="fas fa-list-check"></i></span><h2>مهمة جديدة<small>{{ $group->name }}</small></h2></div>
            <div class="dk-form">
                <div class="dk-field">
                    <label>مين بيسلّم؟</label>
                    <div class="dk-modes">
                        <label class="dk-mode"><input type="radio" name="mode" value="individual" @checked(old('mode', $mode) === 'individual')>
                            <span><i class="fas fa-user"></i><b>مهمة فردية</b><small>كل طالب بيسلّم لوحده</small></span></label>
                        <label class="dk-mode @if(! $teamsCount) is-off @endif"><input type="radio" name="mode" value="team" @checked(old('mode', $mode) === 'team') @disabled(! $teamsCount)>
                            <span><i class="fas fa-people-group"></i><b>مهمة فريق</b><small>{{ $teamsCount ? 'القائد بيسلّم باسم الفريق ('.$teamsCount.' فرق)' : 'اعمل الفرق الأول' }}</small></span></label>
                    </div>
                </div>
                <div class="dk-field"><label for="t-title">عنوان المهمة</label><input id="t-title" type="text" name="title" maxlength="255" required value="{{ old('title') }}" placeholder="مثلاً: تحليل داتا مبيعات حقيقية"></div>
                <div class="dk-field"><label for="t-type">نوعها</label>
                    <select id="t-type" name="type">@foreach($taskTypes as $k => $label)<option value="{{ $k }}" @selected(old('type', $mode === 'team' ? 'project' : 'assignment') === $k)>{{ $label }}</option>@endforeach</select></div>
                <div class="dk-field"><label for="t-desc">المطلوب</label><textarea id="t-desc" name="description" rows="5" placeholder="اشرح المطلوب بالظبط، وإيه اللي هيتسلّم">{{ old('description') }}</textarea></div>
                <div class="dk-field"><label for="t-ins">تعليمات التسليم <span class="dk-dim" style="font-weight:400">(اختياري)</span></label><textarea id="t-ins" name="instructions" rows="3" placeholder="صيغة الملف، اللينكات، المعايير">{{ old('instructions') }}</textarea></div>
            </div>
        </section>
    </div>
    <aside class="dk-stack">
        <section class="dk-card">
            <div class="dk-dh"><span class="dk-chip dk-c-blue"><i class="fas fa-calendar"></i></span><h2>الميعاد والدرجة</h2></div>
            <div class="dk-form">
                <div class="dk-field"><label for="t-due">آخر ميعاد للتسليم</label><input id="t-due" type="date" name="due_date" required min="{{ now()->toDateString() }}" value="{{ old('due_date', now()->addWeek()->toDateString()) }}"><small>التسليم مفتوح لحد آخر اليوم ده.</small></div>
                <div class="dk-field"><label for="t-max">الدرجة النهائية</label><input id="t-max" type="text" inputmode="numeric" name="max_score" required value="{{ old('max_score', 10) }}"></div>
                <div class="dk-field"><label>الحالة</label>
                    <div class="dk-modes dk-modes-sm">
                        <label class="dk-mode"><input type="radio" name="status" value="published" @checked(old('status', 'published') === 'published')><span><b>تتنشر دلوقتي</b><small>الطلاب يوصلهم إشعار</small></span></label>
                        <label class="dk-mode"><input type="radio" name="status" value="draft" @checked(old('status') === 'draft')><span><b>مسودة</b><small>محدش يشوفها</small></span></label>
                    </div>
                </div>
            </div>
        </section>
        <section class="dk-card"><div class="dk-empty">لو الميعاد عدّى ومحدش سلّم: <b style="color:var(--dk-bad)">{{ config('cohort.points.task_missed') }}</b> نقطة لكل طالب (أو لكل أعضاء الفريق). التسليم المتأخر: <b>{{ config('cohort.points.task_late') }}</b>.</div></section>
        <div class="dk-savebar"><button type="submit" class="dk-btn dk-teal"><i class="fas fa-paper-plane"></i> نزّل المهمة</button>
            <a class="dk-btn dk-ghost" href="{{ route('instructor.cohorts.show', [$group, 'tab' => 'tasks']) }}">إلغاء</a></div>
    </aside>
</form>
@endsection
