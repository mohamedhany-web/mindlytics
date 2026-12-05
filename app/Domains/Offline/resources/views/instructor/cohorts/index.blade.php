@extends('layouts.instructor-desk')

@section('title', 'الدفعات')

@section('content')
<div class="dk-h1row">
    <h1>الدفعات</h1>
    <span class="dk-sub1">الجروبات اللي إنت مدرّبها: الحضور، الفرق، المهام، والتزام الطلاب</span>
</div>

@if($rows->isEmpty())
    <section class="dk-card"><div class="dk-empty" style="text-align:center;padding:40px 16px">
        <span class="dk-chip" style="width:46px;height:46px;font-size:20px"><i class="fas fa-people-group"></i></span>
        <p style="margin:10px 0 0;font-weight:700;color:var(--dk-ink)">مفيش جروبات متعيّن عليها لسه.</p>
        <p style="margin:4px 0 0">الإدارة بتفتح الجروب وبتعيّن مدرّبه، وبعدها هيظهر هنا.</p>
    </div></section>
@else
    <div class="dk-cohorts">
        @foreach($rows as $r)
            @php $g = $r['group']; @endphp
            <a class="dk-cohort" href="{{ route('instructor.cohorts.show', $g) }}" data-cohort="{{ $g->id }}">
                <div class="dk-cohort-top">
                    <span class="dk-sub">{{ $g->course->title ?? '' }}</span>
                    <b>{{ $g->name }}</b>
                    <span class="dk-rec-tags">
                        {!! $g->status === 'active' ? '<span class="dk-st dk-good">شغّالة</span>' : '<span class="dk-st dk-mute">'.e($g->status).'</span>' !!}
                        <span class="dk-st dk-mute">{{ $r['offline'] }} حضوري</span>
                        <span class="dk-st dk-info">{{ $r['online'] }} أونلاين</span>
                    </span>
                </div>
                <div class="dk-cohort-facts">
                    <span><b class="dk-num {{ $r['needs_marking'] ? 'dk-is-bad' : '' }}">{{ $r['needs_marking'] }}</b>مستني حضور</span>
                    <span><b class="dk-num {{ $r['at_risk'] ? 'dk-is-bad' : '' }}">{{ $r['at_risk'] }}</b>عليه إنذار</span>
                    <span><b class="dk-num">{{ $r['teams'] }}</b>فريق</span>
                    <span><b>{{ $r['next'] ? \Illuminate\Support\Carbon::parse($r['next']->session_date)->format('d-m') : '—' }}</b>السيشن الجاية</span>
                </div>
            </a>
        @endforeach
    </div>
@endif
@endsection
