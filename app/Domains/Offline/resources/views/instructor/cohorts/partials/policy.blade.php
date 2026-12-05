{{-- ملخص قواعد الالتزام للجروب (من config/cohort.php + تخصيص الجروب) --}}
@php $p = $policy['points']; $w = $policy['warnings']; @endphp
<ul class="dk-rules">
    <li><span>كل طالب بيبدأ بـ</span><b>{{ $policy['base_points'] }} نقطة</b></li>
    <li><span>غياب</span><b class="dk-neg">{{ $p['absent'] }}</b></li>
    <li><span>تأخير</span><b class="dk-neg">{{ $p['late'] }}</b></li>
    <li><span>غياب بعذر</span><b>0</b></li>
    <li><span>مهمة ماتسلّمتش</span><b class="dk-neg">{{ $p['task_missed'] }}</b></li>
    <li><span>مهمة اتسلّمت متأخر</span><b class="dk-neg">{{ $p['task_late'] }}</b></li>
    <li><span>ماشاركش في مهمة الفريق</span><b class="dk-neg">{{ $p['team_excluded'] }}</b></li>
</ul>
<ul class="dk-rules dk-rules-w">
    <li><span class="dk-st dk-info">تنبيه</span><span>بعد {{ $w['notice']['absences'] }} مرات غياب</span></li>
    <li><span class="dk-st dk-warn">إنذار</span><span>{{ $w['warning']['absences'] }} مرات غياب أو النقاط تحت {{ $w['warning']['score_below'] }}</span></li>
    <li><span class="dk-st dk-bad">في خطر</span><span>غياب أكتر من {{ round($w['at_risk']['absence_rate'] * 100) }}% أو النقاط تحت {{ $w['at_risk']['score_below'] }}، والإدارة تقرّر في الشهادة</span></li>
</ul>
