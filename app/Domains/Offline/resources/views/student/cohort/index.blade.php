@extends('layouts.student-dashboard')

@section('title', 'التزامي وفريقي')

@push('styles')
@include('offline::student.cohort.partials.styles')
@endpush

@section('content')
<div class="scx">
    <section class="scx-card">
        <div class="scx-ch"><span class="scx-bub" style="background:var(--sp-lilac)"><i class="fas fa-people-group"></i></span><h2>التزامي وفريقي<small>اختار الجروب</small></h2></div>
        @if($groups->isEmpty())
            <div class="scx-empty">إنت مش مسجّل في جروب دفعة حالياً.</div>
        @else
            <div class="scx-list">
                @foreach($groups as $g)
                    <a class="scx-row" href="{{ route('student.cohort.show', $g) }}" style="grid-template-columns:minmax(0,1fr) auto">
                        <span><b>{{ $g->name }}</b><small>{{ $g->course->title ?? '' }}</small></span><span class="scx-pill scx-p-info">افتح</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
