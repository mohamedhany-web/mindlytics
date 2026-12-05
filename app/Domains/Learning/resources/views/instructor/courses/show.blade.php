@extends('layouts.instructor-desk')

@section('title', $course->title)

{{-- ملف الكورس. السعر مش من صلاحيات المدرّب، فمش بيظهر هنا خالص. --}}

@section('content')
@include('learning::instructor.courses.partials.record-head', ['active' => $tab])

@if($tab === 'overview')
    @php
        $looseTotal = array_sum($record['loose']);
        $lectureStatus = ['scheduled' => ['مجدولة', 'dk-info'], 'live' => ['مباشر', 'dk-bad'], 'completed' => ['خلصت', 'dk-good'], 'cancelled' => ['اتلغت', 'dk-mute']];
    @endphp
    <div class="dk-grid">
        <div class="dk-stack">
            @if($looseTotal)
                <div class="dk-callout">
                    <span class="dk-chip dk-c-warn"><i class="fas fa-triangle-exclamation"></i></span>
                    <div>
                        <b>{{ $looseTotal }} عنصر برّه المنهج، والطلاب مش شايفينه</b>
                        <span>
                            @foreach(['lecture' => 'محاضرة', 'assignment' => 'واجب', 'exam' => 'اختبار'] as $k => $label)
                                @if($record['loose'][$k]){{ $record['loose'][$k] }} {{ $label }}@if(! $loop->last) · @endif @endif
                            @endforeach
                        </span>
                    </div>
                    <a class="dk-btn dk-sm dk-teal" href="{{ route('instructor.courses.curriculum', $course) }}#available">حطّهم في المنهج</a>
                </div>
            @endif

            <section class="dk-card">
                <div class="dk-dh">
                    <span class="dk-chip dk-c-blue"><i class="fas fa-calendar-day"></i></span>
                    <h2>المحاضرات الجاية<small>{{ $record['lectures'] }} محاضرة في الكورس</small></h2>
                    <a href="{{ route('instructor.content.index', ['course' => $course->id, 'type' => 'lecture']) }}">كل المحاضرات</a>
                </div>
                @if($upcoming->isEmpty())
                    <div class="dk-empty">مفيش محاضرات جاية. <a class="dk-rl" href="{{ route('instructor.lectures.create', ['course_id' => $course->id]) }}">جدول محاضرة</a></div>
                @else
                    <ul class="dk-tasks">
                        @foreach($upcoming as $lecture)
                            @php [$stLabel, $stClass] = $lectureStatus[$lecture->status] ?? [$lecture->status, 'dk-mute']; @endphp
                            <li class="dk-task">
                                <span class="dk-when">
                                    <b>{{ $lecture->scheduled_at?->format('d') }}</b>
                                    <small>{{ $lecture->scheduled_at?->locale('ar')->translatedFormat('M') }}</small>
                                </span>
                                <span>
                                    <a class="dk-rl" href="{{ route('instructor.lectures.show', $lecture) }}">{{ $lecture->title }}</a>
                                    <span class="dk-t-meta">{{ $lecture->scheduled_at?->locale('ar')->translatedFormat('l · H:i') }}@if($lecture->duration_minutes) · {{ $lecture->duration_minutes }} دقيقة @endif</span>
                                </span>
                                <span class="dk-t-acts">
                                    <span class="dk-st {{ $stClass }}">{{ $stLabel }}</span>
                                    <a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.lectures.edit', $lecture) }}">تعديل</a>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="dk-card">
                <div class="dk-dh">
                    <span class="dk-chip dk-c-bad"><i class="fas fa-file-pen"></i></span>
                    <h2>الواجبات<small>{{ $record['assignments'] }} واجب</small></h2>
                    <a href="{{ route('instructor.content.index', ['course' => $course->id, 'type' => 'assignment']) }}">كل الواجبات</a>
                </div>
                @if($assignments->isEmpty())
                    <div class="dk-empty">مفيش واجبات لسه.</div>
                @else
                    <div class="dk-tw"><table class="dk-tbl">
                        <thead><tr><th>الواجب</th><th>التسليم</th><th>التسليمات</th><th>مستني تصحيح</th><th></th></tr></thead>
                        <tbody>
                        @foreach($assignments as $a)
                            <tr>
                                <td><a class="dk-rl" href="{{ route('instructor.assignments.show', $a) }}">{{ $a->title }}</a>
                                    <span class="dk-sub">{!! $a->status === 'published' ? '<span class="dk-st dk-good">منشور</span>' : '<span class="dk-st dk-mute">مسودة</span>' !!}</span></td>
                                <td class="dk-num">{{ $a->due_date ? \Illuminate\Support\Carbon::parse($a->due_date)->format('d-m · H:i') : '—' }}</td>
                                <td class="dk-num">{{ (int) $a->submissions_count }}</td>
                                <td class="dk-num">{!! $a->pending_count ? '<span class="dk-st dk-bad">'.(int) $a->pending_count.'</span>' : '<span class="dk-dim">0</span>' !!}</td>
                                <td style="text-align:left;white-space:nowrap">
                                    @if($a->pending_count)<a class="dk-btn dk-sm dk-teal" href="{{ route('instructor.grading.index', ['assignment' => $a->id]) }}">صحّح</a>@endif
                                    <a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.assignments.edit', $a) }}">تعديل</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                @endif
            </section>

            <section class="dk-card">
                <div class="dk-dh">
                    <span class="dk-chip"><i class="fas fa-clipboard-check"></i></span>
                    <h2>الاختبارات<small>{{ $record['exams'] }} اختبار</small></h2>
                    <a href="{{ route('instructor.content.index', ['course' => $course->id, 'type' => 'exam']) }}">كل الاختبارات</a>
                </div>
                @if($exams->isEmpty())
                    <div class="dk-empty">مفيش اختبارات لسه.</div>
                @else
                    <div class="dk-tw"><table class="dk-tbl">
                        <thead><tr><th>الاختبار</th><th>الأسئلة</th><th>الحالة</th><th></th></tr></thead>
                        <tbody>
                        @foreach($exams as $exam)
                            <tr>
                                <td><a class="dk-rl" href="{{ route('instructor.exams.show', $exam) }}">{{ $exam->title }}</a></td>
                                <td class="dk-num">{!! $exam->questions_count ? (int) $exam->questions_count : '<span class="dk-st dk-warn">مفيش أسئلة</span>' !!}</td>
                                <td>{!! $exam->is_active ? '<span class="dk-st dk-good">شغّال</span>' : '<span class="dk-st dk-mute">موقوف</span>' !!}</td>
                                <td style="text-align:left;white-space:nowrap">
                                    @if(Route::has('instructor.exams.questions.manage'))<a class="dk-btn dk-sm dk-ghost" href="{{ route('instructor.exams.questions.manage', $exam) }}">الأسئلة</a>@endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                @endif
            </section>
        </div>

        <aside class="dk-stack">
            <section class="dk-card">
                <div class="dk-dh">
                    <span class="dk-chip dk-c-good"><i class="fas fa-list-check"></i></span>
                    <h2>جاهزية الكورس<small>{{ $record['ready'] }} من {{ count($record['checks']) }} خلصانين</small></h2>
                </div>
                <ul class="dk-checks">
                    @foreach($record['checks'] as $c)
                        @php
                            $url = match ($c['tab']) {
                                'curriculum' => route('instructor.courses.curriculum', $course),
                                'description' => route('instructor.courses.show', [$course, 'tab' => 'description']),
                                default => route('instructor.lectures.create', ['course_id' => $course->id]),
                            };
                        @endphp
                        <li class="{{ $c['done'] ? 'is-done' : '' }}">
                            <i class="fas {{ $c['done'] ? 'fa-circle-check' : 'fa-circle' }}"></i>
                            <span><b>{{ $c['label'] }}</b><small>{{ $c['hint'] }}</small></span>
                            @unless($c['done'])<a class="dk-btn dk-sm dk-ghost" href="{{ $url }}">ابدأ</a>@endunless
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="dk-card">
                <div class="dk-dh"><span class="dk-chip"><i class="fas fa-bolt"></i></span><h2>أضف للكورس</h2></div>
                <div class="dk-quick">
                    <a href="{{ route('instructor.lectures.create', ['course_id' => $course->id]) }}"><i class="fas fa-chalkboard-user dk-t-lecture"></i>محاضرة</a>
                    <a href="{{ route('instructor.assignments.create', ['advanced_course_id' => $course->id]) }}"><i class="fas fa-file-pen dk-t-assignment"></i>واجب</a>
                    <a href="{{ route('instructor.exams.create', ['advanced_course_id' => $course->id]) }}"><i class="fas fa-clipboard-check dk-t-exam"></i>اختبار</a>
                    <a href="{{ route('instructor.courses.curriculum', $course) }}"><i class="fas fa-folder-plus dk-t-other"></i>قسم في المنهج</a>
                </div>
                <div class="dk-empty" style="border-top:1px solid var(--dk-line);padding:10px 16px">
                    <a class="dk-rl" href="{{ route('instructor.courses.mind-map.edit', $course) }}"><i class="fas fa-diagram-project"></i> الخريطة الذهنية للكورس</a>
                </div>
            </section>
        </aside>
    </div>

@elseif($tab === 'description')
    @php
        $skillsText = implode("\n", is_array($course->skills) ? $course->skills : []);
        $fields = [
            'الواجهة' => [
                'hook' => ['جملة الافتتاح', 'سطر واحد بيظهر تحت اسم الكورس ويشدّ الطالب.', 'input'],
                'description' => ['وصف الكورس', 'الكورس ده عن إيه، وبيختلف في إيه.', 8],
            ],
            'هيتعلم إيه' => [
                'what_you_learn' => ['هتتعلم إيه', 'كل نقطة في سطر، وهتظهر للطالب كقايمة.', 6],
                'objectives' => ['أهداف الكورس', 'هدف في كل سطر.', 4],
                'skills_text' => ['المهارات', 'مهارة في كل سطر (مثلاً Python أو تحليل بيانات).', 3],
            ],
            'مناسب لمين' => [
                'suitable_for' => ['مناسب لمين', 'مين الطالب اللي هيستفيد أكتر.', 3],
                'prerequisites' => ['محتاج يكون عارف إيه قبلها', '', 3],
                'requirements' => ['المتطلبات', 'جهاز، برامج، أدوات…', 3],
            ],
            'عنّك' => [
                'instructor_info' => ['نبذة عن المدرّب', 'بتظهر في صفحة الكورس.', 4],
            ],
        ];
        $valueOf = fn ($name) => old($name, $name === 'skills_text' ? $skillsText : $course->{$name});
        $learnLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $course->what_you_learn))));
    @endphp
    <div class="dk-grid" style="grid-template-columns:minmax(0,1.5fr) minmax(0,1fr)">
        <form method="POST" action="{{ route('instructor.courses.description.update', $course) }}" class="dk-stack" id="dkDescForm">
            @csrf
            @method('PUT')
            @if($errors->any())
                <div class="dk-alert dk-err">{{ $errors->first() }}</div>
            @endif
            @foreach($fields as $group => $groupFields)
                <section class="dk-card">
                    <div class="dk-dh"><h2>{{ $group }}</h2></div>
                    <div class="dk-form">
                        @foreach($groupFields as $name => [$label, $hint, $rows])
                            <div class="dk-field">
                                <label for="f-{{ $name }}">{{ $label }}</label>
                                @if($rows === 'input')
                                    <input id="f-{{ $name }}" name="{{ $name }}" type="text" maxlength="500" value="{{ $valueOf($name) }}">
                                @else
                                    <textarea id="f-{{ $name }}" name="{{ $name }}" rows="{{ $rows }}">{{ $valueOf($name) }}</textarea>
                                @endif
                                @if($hint)<small>{{ $hint }}</small>@endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
            <div class="dk-savebar">
                <button type="submit" class="dk-btn dk-teal"><i class="fas fa-check"></i> حفظ التوصيف</button>
                <span class="dk-dim">التوصيف بيظهر للطالب في صفحة الكورس على طول.</span>
            </div>
        </form>

        <aside class="dk-stack dk-sticky">
            <section class="dk-card">
                <div class="dk-dh"><span class="dk-chip dk-c-blue"><i class="fas fa-eye"></i></span><h2>الطالب هيشوف كده<small>آخر نسخة محفوظة</small></h2></div>
                <div class="dk-preview">
                    <h3>{{ $course->title }}</h3>
                    @if(filled($course->hook))<p class="dk-pv-hook">{{ $course->hook }}</p>@endif
                    @if(filled($course->description))<p>{{ \Illuminate\Support\Str::limit(strip_tags((string) $course->description), 260) }}</p>@else<p class="dk-dim">لسه مفيش وصف.</p>@endif
                    @if($learnLines)
                        <b>هتتعلم إيه</b>
                        <ul>@foreach(array_slice($learnLines, 0, 6) as $line)<li>{{ ltrim($line, "-•* ") }}</li>@endforeach</ul>
                    @endif
                    @if(is_array($course->skills) && count($course->skills))
                        <div class="dk-pv-skills">@foreach($course->skills as $skill)<span>{{ $skill }}</span>@endforeach</div>
                    @endif
                </div>
            </section>
            <section class="dk-card">
                <div class="dk-dh"><span class="dk-chip dk-c-warn"><i class="fas fa-lock"></i></span><h2>البيانات الأساسية<small>بتتغيّر من الإدارة</small></h2></div>
                <div class="dk-empty">
                    اسم الكورس والمواعيد والتفعيل والحذف مش من هنا. لو محتاج تغيّر حاجة منهم ابعت طلب، والإدارة هترد عليك.
                    <div style="margin-top:10px"><button type="button" class="dk-btn dk-sm dk-ghost" onclick="document.getElementById('dkReqDlg').showModal()"><i class="fas fa-paper-plane"></i> طلب للإدارة</button></div>
                </div>
            </section>
        </aside>
    </div>

@else {{-- students --}}
    <div class="dk-grid" style="grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)">
        <section class="dk-card">
            <div class="dk-dh">
                <span class="dk-chip dk-c-good"><i class="fas fa-user-graduate"></i></span>
                <h2>الطلاب<small>{{ $enrollments->total() }} طالب نشط</small></h2>
                <a href="{{ route('instructor.attendance.index') }}">الحضور</a>
            </div>
            @if($enrollments->isEmpty())
                <div class="dk-empty">مفيش طلاب نشطين في الكورس ده لسه.</div>
            @else
                <div class="dk-tw"><table class="dk-tbl">
                    <thead><tr><th>الطالب</th><th>الاشتراك</th><th>التقدّم</th><th>من</th></tr></thead>
                    <tbody>
                    @foreach($enrollments as $en)
                        @php $p = max(0, min(100, (int) $en->progress)); @endphp
                        <tr>
                            <td><span style="font-weight:700">{{ $en->user->name ?? 'طالب' }}</span><span class="dk-sub">{{ $en->user->email ?? '' }}</span></td>
                            <td>{!! $en->enrollment_type === 'scholarship' ? '<span class="dk-st dk-warn">منحة</span>' : '<span class="dk-st dk-mute">عادي</span>' !!}</td>
                            <td style="min-width:140px"><span class="dk-prog"><i style="width:{{ $p }}%"></i></span><span class="dk-sub dk-num">{{ $p }}%</span></td>
                            <td class="dk-num dk-dim">{{ ($en->activated_at ?? $en->enrolled_at ?? $en->created_at)?->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
                @if($enrollments->hasPages())<div class="dk-pager">{{ $enrollments->links() }}</div>@endif
            @endif
        </section>

        <aside class="dk-stack">
            <section class="dk-card">
                <div class="dk-dh">
                    <span class="dk-chip"><i class="fas fa-people-group"></i></span>
                    <h2>المجموعات<small>{{ $groups->count() }} مجموعة</small></h2>
                    <a href="{{ route('instructor.groups.create', ['course_id' => $course->id]) }}">＋ مجموعة</a>
                </div>
                @if($groups->isEmpty())
                    <div class="dk-empty">مفيش مجموعات للكورس ده.</div>
                @else
                    <ul class="dk-tasks">
                        @foreach($groups as $g)
                            <li class="dk-task" style="grid-template-columns:minmax(0,1fr) auto">
                                <span><a class="dk-rl" href="{{ route('instructor.groups.show', $g) }}">{{ $g->name }}</a></span>
                                <span class="dk-st dk-mute">{{ (int) $g->members_count }} طالب</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </aside>
    </div>
@endif
@endsection
