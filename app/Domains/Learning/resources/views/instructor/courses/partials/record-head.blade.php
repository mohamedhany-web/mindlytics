{{--
    رأس «ملف الكورس»: مشترك بين صفحة الكورس وصفحة المنهج.
    المتغيرات: $course, $record (InstructorDeskService::courseRecord), $active (overview|curriculum|description|students)
    مفيش سعر هنا. البيانات الأساسية بتتغيّر بطلب للإدارة.
--}}
@php
    $tabs = [
        'overview' => ['label' => 'نظرة عامة', 'icon' => 'fa-gauge', 'url' => route('instructor.courses.show', $course)],
        'curriculum' => ['label' => 'المنهج', 'icon' => 'fa-sitemap', 'url' => route('instructor.courses.curriculum', $course), 'count' => $record['items']],
        'description' => ['label' => 'التوصيف', 'icon' => 'fa-pen-nib', 'url' => route('instructor.courses.show', [$course, 'tab' => 'description'])],
        'students' => ['label' => 'الطلاب', 'icon' => 'fa-user-graduate', 'url' => route('instructor.courses.show', [$course, 'tab' => 'students']), 'count' => $record['students']],
    ];
    $looseTotal = array_sum($record['loose']);
    $reqBase = $course->title.' (#'.$course->id.')';
@endphp
<header class="dk-rec" data-course-record="{{ $course->id }}">
    <div class="dk-rec-top">
        <div class="dk-rec-id">
            <nav class="dk-crumbs"><a href="{{ route('instructor.courses.index') }}">كورساتي</a><span>/</span><span>ملف الكورس</span></nav>
            <h1>{{ $course->title }}</h1>
            <div class="dk-rec-tags">
                {!! $course->is_active ? '<span class="dk-st dk-good">شغّال</span>' : '<span class="dk-st dk-mute">موقوف</span>' !!}
                @if($record['isScholarship'])<span class="dk-st dk-warn"><i class="fas fa-graduation-cap"></i> كورس منحة</span>@endif
                @if($course->academicYear)<span class="dk-st dk-mute">{{ $course->academicYear->name }}</span>@endif
                @if($course->academicSubject)<span class="dk-st dk-mute">{{ $course->academicSubject->name }}</span>@endif
            </div>
        </div>
        <div class="dk-rec-acts">
            <a class="dk-btn dk-teal" href="{{ route('instructor.courses.curriculum', $course) }}#add"><i class="fas fa-plus"></i> أضف للمنهج</a>
            @if($record['isScholarship'] && $course->scholarshipProgram)
                <a class="dk-btn dk-ghost" href="{{ route('instructor.scholarships.show', $course->scholarshipProgram) }}"><i class="fas fa-graduation-cap"></i> برنامج المنحة</a>
            @endif
            <button type="button" class="dk-btn dk-ghost" onclick="document.getElementById('dkReqDlg').showModal()"><i class="fas fa-paper-plane"></i> طلب للإدارة</button>
        </div>
    </div>

    <div class="dk-rec-facts">
        <div class="dk-fact"><b class="dk-num">{{ $record['students'] }}</b><span>طالب نشط</span></div>
        <div class="dk-fact"><b class="dk-num">{{ $record['items'] }}</b><span>عنصر في المنهج · {{ $record['sections'] }} قسم</span></div>
        <a class="dk-fact" href="{{ route('instructor.grading.index') }}"><b class="dk-num {{ $record['pending'] ? 'dk-is-bad' : '' }}">{{ $record['pending'] }}</b><span>مستني تصحيح</span></a>
        <div class="dk-fact"><b>{{ $record['nextLecture'] ? $record['nextLecture']->scheduled_at->locale('ar')->translatedFormat('D j M · H:i') : '—' }}</b><span>المحاضرة الجاية</span></div>
        <div class="dk-fact dk-ready" title="جاهزية الكورس">
            <span class="dk-ready-bar">@foreach($record['checks'] as $c)<i class="{{ $c['done'] ? 'is-done' : '' }}"></i>@endforeach</span>
            <span>جاهزية {{ $record['ready'] }} من {{ count($record['checks']) }}</span>
        </div>
    </div>

    <nav class="dk-rtabs" aria-label="أقسام ملف الكورس">
        @foreach($tabs as $key => $t)
            <a href="{{ $t['url'] }}" class="{{ $active === $key ? 'is-on' : '' }}" @if($active === $key) aria-current="page" @endif>
                <i class="fas {{ $t['icon'] }}"></i>{{ $t['label'] }}
                @isset($t['count'])<b>{{ $t['count'] }}</b>@endisset
                @if($key === 'curriculum' && $looseTotal)<span class="dk-dot" title="{{ $looseTotal }} عنصر برّه المنهج"></span>@endif
                @if($key === 'description' && ! $record['checks'][0]['done'])<span class="dk-dot" title="التوصيف ناقص"></span>@endif
            </a>
        @endforeach
    </nav>
</header>

<dialog id="dkReqDlg" class="dk-dlg">
    <form method="POST" action="{{ route('instructor.management-requests.store') }}">
        @csrf
        <div class="dk-dlg-h">
            <span class="dk-chip"><i class="fas fa-paper-plane"></i></span>
            <h2>طلب للإدارة<small>{{ $course->title }}</small></h2>
            <button type="button" class="dk-ibtn" onclick="this.closest('dialog').close()" aria-label="إغلاق"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="dk-dlg-b dk-form">
            <p class="dk-note"><i class="fas fa-circle-info"></i> اسم الكورس ومواعيده وتفعيله وحذفه من صلاحيات الإدارة. ابعت طلبك وهيوصلك الرد في «طلباتي للإدارة».</p>
            <label for="dkReqSubject">نوع الطلب</label>
            <select id="dkReqSubject" name="subject" required>
                <option value="طلب تعديل البيانات الأساسية: {{ $reqBase }}">تعديل البيانات الأساسية (الاسم، المواعيد، الصورة…)</option>
                <option value="طلب إيقاف/تفعيل: {{ $reqBase }}">إيقاف أو تفعيل الكورس</option>
                <option value="طلب حذف الكورس: {{ $reqBase }}">حذف الكورس</option>
                <option value="طلب بخصوص: {{ $reqBase }}">حاجة تانية</option>
            </select>
            <label for="dkReqMsg">التفاصيل</label>
            <textarea id="dkReqMsg" name="message" rows="5" required maxlength="5000" placeholder="اكتب بالظبط عايز إيه يتغيّر، وليه"></textarea>
        </div>
        <div class="dk-dlg-f">
            <button type="submit" class="dk-btn dk-teal"><i class="fas fa-paper-plane"></i> ابعت الطلب</button>
            <button type="button" class="dk-btn dk-ghost" onclick="this.closest('dialog').close()">إلغاء</button>
        </div>
    </form>
</dialog>
