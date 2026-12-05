@extends('layouts.admin')

@section('title', 'التزام الدفعات')
@section('header', 'التزام الدفعات')

@section('content')
<div class="space-y-6" data-admin-cohorts>
    <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-200">
        <h1 class="text-2xl font-bold text-gray-900">التزام الدفعات</h1>
        <p class="text-gray-600 mt-1">السيشنات اللي المدرّبين ماسجّلوش حضورها، والطلاب اللي عليهم إنذار أو في خطر، وقرار الشهادة.</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-5">
            <div class="rounded-lg bg-gray-50 border border-gray-200 p-4"><div class="text-2xl font-bold">{{ $rows->count() }}</div><div class="text-sm text-gray-600">جروب شغّال</div></div>
            <div class="rounded-lg bg-red-50 border border-red-200 p-4"><div class="text-2xl font-bold text-red-700">{{ $rows->sum('missing') }}</div><div class="text-sm text-red-700">سيشن من غير حضور</div></div>
            <div class="rounded-lg bg-red-50 border border-red-200 p-4"><div class="text-2xl font-bold text-red-700">{{ $warnings->where('level', 'at_risk')->count() }}</div><div class="text-sm text-red-700">طالب في خطر</div></div>
            <div class="rounded-lg bg-amber-50 border border-amber-200 p-4"><div class="text-2xl font-bold text-amber-700">{{ $warnings->where('level', 'warning')->count() }}</div><div class="text-sm text-amber-700">إنذار مفتوح</div></div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200"><h2 class="text-lg font-bold text-gray-900">الطلاب اللي محتاجين قرار</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50"><tr>
                    <th class="px-4 py-3 text-right font-semibold text-gray-600">الطالب</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-600">الجروب</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-600">المستوى</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-600">السبب</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-600">القرار</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse($warnings as $w)
                    <tr>
                        <td class="px-4 py-3"><div class="font-semibold text-gray-900">{{ $w->student->name ?? '—' }}</div><div class="text-xs text-gray-500" dir="ltr">{{ $w->student->phone ?? '' }}</div></td>
                        <td class="px-4 py-3"><div>{{ $w->group->name ?? '' }}</div><div class="text-xs text-gray-500">{{ $w->group->course->title ?? '' }}</div></td>
                        <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $w->level === 'at_risk' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' }}">{{ $w->label() }}</span></td>
                        <td class="px-4 py-3 text-gray-700">{{ $w->reason }}<div class="text-xs text-gray-500">{{ $w->created_at->format('Y-m-d') }}</div></td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.cohorts.warnings.resolve', $w) }}" class="flex flex-wrap gap-2 items-center">
                                @csrf
                                <select name="resolution" class="px-2 py-1.5 border border-gray-300 rounded-lg text-sm">
                                    @foreach(\App\Domains\Offline\Models\CohortWarning::RESOLUTIONS as $k => $label)<option value="{{ $k }}" @selected($w->level === 'at_risk' && $k === 'certificate_hold')>{{ $label }}</option>@endforeach
                                </select>
                                <input type="text" name="note" maxlength="500" placeholder="ملاحظة" class="px-2 py-1.5 border border-gray-300 rounded-lg text-sm w-36">
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-sm font-medium">سجّل</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">مفيش طلاب عليهم إنذار مفتوح.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200"><h2 class="text-lg font-bold text-gray-900">تسجيل الحضور في الجروبات</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50"><tr>
                    <th class="px-4 py-3 text-right font-semibold text-gray-600">الجروب</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-600">المدرّب</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-600">الطلاب</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-600">سيشنات اتعملت</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-600">من غير حضور</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-600"></th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse($rows->sortByDesc('missing') as $r)
                    <tr class="{{ $r['missing'] ? 'bg-red-50/40' : '' }}">
                        <td class="px-4 py-3"><div class="font-semibold">{{ $r['group']->name }}</div><div class="text-xs text-gray-500">{{ $r['group']->course->title ?? '' }}</div></td>
                        <td class="px-4 py-3">{{ $r['group']->instructor->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $r['students'] }}</td>
                        <td class="px-4 py-3">{{ $r['held'] }}</td>
                        <td class="px-4 py-3">
                            @if($r['missing'])<span class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">{{ $r['missing'] }}</span>
                                <div class="text-xs text-gray-500 mt-1">أقدمها {{ $r['oldest_missing']->ends_at->locale('ar')->diffForHumans() }}</div>
                            @else<span class="text-green-700 font-semibold">كله متسجّل</span>@endif
                        </td>
                        <td class="px-4 py-3 text-left"><a href="{{ route('admin.cohorts.export', $r['group']) }}" class="text-blue-600 hover:underline text-sm"><i class="fas fa-file-excel"></i> Excel</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">مفيش جروبات شغّالة فيها طلاب.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($resolved->isNotEmpty())
        <div class="bg-white rounded-xl shadow-lg border border-gray-200 p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-3">آخر القرارات</h2>
            <ul class="space-y-2 text-sm">
                @foreach($resolved as $w)
                    <li class="flex flex-wrap gap-2"><b>{{ $w->student->name ?? '' }}</b><span class="text-gray-500">{{ $w->group->name ?? '' }} · {{ $w->label() }}</span><span class="text-gray-800">← {{ \App\Domains\Offline\Models\CohortWarning::RESOLUTIONS[$w->resolution] ?? $w->resolution }}</span><span class="text-gray-400">{{ $w->resolved_at->format('Y-m-d') }}</span></li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
@endsection
