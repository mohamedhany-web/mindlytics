{{--
    مكتب المدرّب — الإطار الإداري: سطر علوي + شريط أدوات مقسّم مجموعات (ribbon) بدل القائمة الجانبية.
    بيقدّم لصفحات المدرّب نفس اللي layouts.app كان بيقدّمه: title / header / content، و stacks styles و scripts،
    و enable-content-protection، ورسائل success و error، و Tailwind و Alpine و Font Awesome.
    layouts.app نفسه مشترك مع الطالب ومش بيتلمس.
--}}
@php
    $dkUser = auth()->user();
    $dkIsInstructor = $dkUser && ($dkUser->isInstructor() || $dkUser->isTeacher() || in_array(strtolower((string) $dkUser->role), ['teacher', 'instructor'], true));
    $dkCan = fn (string $perm) => $dkIsInstructor || ($dkUser && $dkUser->hasPermission($perm));
    $dkR = fn (string $name, $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : null;

    try {
        $dkHasPaths = $dkUser ? $dkUser->teachingLearningPaths()->exists() : false;
    } catch (\Throwable $e) {
        $dkHasPaths = false;
    }
    try {
        $dkPendingGrading = $dkUser ? app(\App\Domains\Learning\Services\InstructorDeskService::class)->pendingCount($dkUser) : 0;
    } catch (\Throwable $e) {
        $dkPendingGrading = 0;
    }
    try {
        $dkCohortDue = $dkUser ? app(\App\Domains\Offline\Services\CohortService::class)->attendanceDueFor($dkUser)->count() : 0;
    } catch (\Throwable $e) {
        $dkCohortDue = 0;
    }

    // زرار: [label, icon, url, routeIs patterns, count?]  — كل زرار ظاهر على طول، من غير قوايم منسدلة
    $dkBtn = fn (string $label, string $icon, ?string $url, array $on = [], int $count = 0, ?array $menu = null) => $url || $menu
        ? compact('label', 'icon', 'url', 'on', 'count', 'menu') : null;

    $dkGroups = array_values(array_filter(array_map(fn ($g) => ['label' => $g[0], 'buttons' => array_values(array_filter($g[1]))], [
        ['التدريس', [
            $dkBtn('الرئيسية', 'fa-house', $dkR('dashboard'), ['dashboard']),
            $dkCan('instructor.view.courses') ? $dkBtn('الكورسات', 'fa-book', null, ['instructor.courses.*', 'instructor.offline-courses.*', 'instructor.online-group-courses.*', 'instructor.learning-path.*', 'instructor.learning-patterns.*'], 0, array_values(array_filter([
                ['الكورسات الأونلاين', $dkR('instructor.courses.index')],
                ['الكورسات الأوفلاين', $dkR('instructor.offline-courses.index')],
                ['كورسات الجروبات الأونلاين', $dkR('instructor.online-group-courses.index')],
                $dkHasPaths ? ['مساراتي التعليمية', $dkR('instructor.learning-path.index')] : null,
            ], fn ($i) => $i && $i[1]))) : null,
            $dkIsInstructor ? $dkBtn('التقويم', 'fa-calendar-days', $dkR('instructor.calendar'), ['instructor.calendar']) : null,
            $dkCan('instructor.view.tasks') ? $dkBtn('المهام', 'fa-list-check', $dkR('instructor.tasks.index'), ['instructor.tasks.*']) : null,
        ]],
        ['المحتوى والتقييم', [
            // زرار واحد للمحتوى: الضغطة بتفتح القائمة الموحّدة، والسهم بيوصل لصفحات كل نوع القديمة
            $dkBtn('المحتوى', 'fa-layer-group', $dkR('instructor.content.index'), ['instructor.content.*', 'instructor.lectures.*', 'instructor.exams.*', 'instructor.assignments.index', 'instructor.assignments.show', 'instructor.assignments.create', 'instructor.assignments.edit'], 0, array_values(array_filter([
                ['كل المحتوى', $dkR('instructor.content.index')],
                $dkCan('instructor.manage.lectures') ? ['المحاضرات', $dkR('instructor.lectures.index')] : null,
                $dkCan('instructor.manage.assignments') ? ['الواجبات', $dkR('instructor.assignments.index')] : null,
                $dkCan('instructor.manage.exams') ? ['الاختبارات', $dkR('instructor.exams.index')] : null,
            ], fn ($i) => $i && $i[1]))),
            $dkCan('instructor.manage.assignments') ? $dkBtn('التصحيح', 'fa-check-double', $dkR('instructor.grading.index'), ['instructor.grading.*', 'instructor.assignments.submissions'], $dkPendingGrading) : null,
            $dkIsInstructor ? $dkBtn('بنك الأسئلة', 'fa-database', $dkR('instructor.question-banks.index'), ['instructor.question-banks.*', 'instructor.questions.*']) : null,
        ]],
        ['الطلاب', [
            $dkBtn('الدفعات', 'fa-users-rectangle', $dkR('instructor.cohorts.index'), ['instructor.cohorts.*'], $dkCohortDue),
            $dkCan('instructor.manage.groups') ? $dkBtn('المجموعات', 'fa-people-group', $dkR('instructor.groups.index'), ['instructor.groups.*']) : null,
            $dkCan('instructor.manage.attendance') ? $dkBtn('الحضور', 'fa-user-check', $dkR('instructor.attendance.index'), ['instructor.attendance.*']) : null,
            $dkBtn('المنح', 'fa-graduation-cap', $dkR('instructor.scholarships.students.index'), ['instructor.scholarships.*']),
            $dkBtn('المشاريع', 'fa-images', $dkR('instructor.portfolio.index'), ['instructor.portfolio.*']),
        ]],
        ['الحساب', [
            $dkBtn('المالية', 'fa-wallet', $dkR('instructor.agreements.index'), ['instructor.agreements.*', 'instructor.transfer-account.*', 'instructor.withdrawals.*'], 0, array_values(array_filter([
                ['الاتفاقيات والأرباح', $dkR('instructor.agreements.index')],
                ['حساب التحويل', $dkR('instructor.transfer-account.index')],
                ['طلبات السحب', $dkR('instructor.withdrawals.index')],
            ], fn ($i) => $i && $i[1]))),
        ]],
    ]), fn ($g) => count($g['buttons'])));

    $dkIsOn = fn (array $b) => ! empty($b['on']) && request()->routeIs(...$b['on']);

    $dkQuick = array_values(array_filter([
        $dkCan('instructor.manage.lectures') ? ['محاضرة', 'fa-chalkboard-user', $dkR('instructor.lectures.create')] : null,
        $dkCan('instructor.manage.assignments') ? ['واجب', 'fa-file-pen', $dkR('instructor.assignments.create')] : null,
        $dkCan('instructor.manage.exams') ? ['اختبار', 'fa-clipboard-question', $dkR('instructor.exams.create')] : null,
        $dkIsInstructor ? ['بنك أسئلة', 'fa-database', $dkR('instructor.question-banks.create')] : null,
        $dkCan('instructor.manage.groups') ? ['مجموعة', 'fa-people-group', $dkR('instructor.groups.create')] : null,
        ['طلب للإدارة', 'fa-paper-plane', $dkR('instructor.management-requests.create')],
    ], fn ($q) => $q && $q[2]));

    $dkUserMenu = array_values(array_filter([
        ['ملفي الشخصي', $dkR('instructor.profile')],
        ['التسويق الشخصي', $dkR('instructor.personal-branding.edit')],
        ($dkCan('instructor.view.tasks') && $dkR('instructor.management-requests.index')) ? ['طلبات الإدارة', $dkR('instructor.management-requests.index')] : null,
        ($dkUser && ($dkUser->is_community_contributor ?? false)) ? ['مجتمع الذكاء الاصطناعي', $dkR('community.dashboard')] : null,
        ($dkUser && $dkUser->isAdmin()) ? ['لوحة الإدارة', $dkR('admin.dashboard')] : null,
        ($dkUser && $dkUser->hasPermission('student.view.settings')) ? ['الإعدادات', $dkR('settings')] : null,
    ], fn ($q) => $q && $q[1]));

    $dkInitials = $dkUser ? mb_substr(trim((string) $dkUser->name), 0, 1) : '؟';
    $dkShowContentProtection = ! empty(trim((string) ($__env->yieldContent('enable-content-protection') ?? '')));
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Mindlytics') }} - @yield('title', __('auth.dashboard'))</title>
    @include('components.favicon-meta')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @if($dkShowContentProtection)
    <script>
        window.Laravel = { user: { name: '{{ auth()->check() ? auth()->user()->name : "زائر" }}' } };
    </script>
    <script src="{{ asset('js/platform-protection.js') }}"></script>
    @endif
    @include('layouts.partials.instructor-desk-styles')
    @stack('styles')
</head>
<body class="dk-body" data-desk-frame>
    <header class="dk-head" x-data="{ open: null }" @keydown.escape.window="open = null" @click.outside="open = null">
        {{-- السطر العلوي: الهوية، والبحث، والإنشاء، والإشعارات، والحساب --}}
        <div class="dk-topline">
            <a href="{{ $dkR('dashboard') }}" class="dk-brand" aria-label="الرئيسية">
                <svg viewBox="0 0 40 40" aria-hidden="true"><defs><linearGradient id="dk-lg" x1="0" x2="1"><stop offset="0" stop-color="#29B6E0"/><stop offset="1" stop-color="#6CC7AF"/></linearGradient></defs><rect x="6" y="6" width="7" height="28" rx="3.5" fill="url(#dk-lg)"/><rect x="16.5" y="12" width="7" height="16" rx="3.5" fill="url(#dk-lg)"/><rect x="27" y="6" width="7" height="28" rx="3.5" fill="url(#dk-lg)"/></svg>
                <span>Mindlytics</span><small>مكتب المدرّب</small>
            </a>

            @if($dkR('instructor.content.index'))
                <form method="get" action="{{ $dkR('instructor.content.index') }}" class="dk-search" role="search">
                    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                    <label class="dk-sr" for="dk-global-search">بحث في المحتوى</label>
                    <input id="dk-global-search" type="search" name="q" placeholder="ابحث عن محاضرة أو واجب أو كورس…" value="{{ request()->routeIs('instructor.content.*') ? request('q') : '' }}">
                </form>
            @endif

            <span class="dk-grow"></span>

            @if(count($dkQuick))
                <div class="dk-pop">
                    <button type="button" class="dk-create" @click="open = open === 'qc' ? null : 'qc'" :aria-expanded="open === 'qc'"><i class="fas fa-plus"></i> إنشاء</button>
                    <div class="dk-menu" x-cloak x-show="open === 'qc'" role="menu" aria-label="إنشاء">
                        @foreach($dkQuick as $q)
                            <a role="menuitem" href="{{ $q[2] }}"><i class="fas {{ $q[1] }}"></i> {{ $q[0] }}</a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($dkR('nav-notifications.recent'))
                <div class="dk-pop" x-data="window.__navNotifications()">
                    <button type="button" class="dk-ibtn" aria-label="الإشعارات" @click="toggle()">
                        <i class="fas fa-bell"></i>
                        <template x-if="unreadCount > 0"><span class="dk-bdg" x-text="unreadCount > 99 ? '99+' : unreadCount"></span></template>
                    </button>
                    <div class="dk-menu dk-notif" x-cloak x-show="open" @click.outside="open = false">
                        <div class="dk-nh"><span>الإشعارات</span><button type="button" class="dk-linkbtn" @click="markAllRead()" x-show="unreadCount > 0">تعليم الكل كمقروء</button></div>
                        <template x-if="loading && items.length === 0"><div class="dk-empty">بيحمّل…</div></template>
                        <template x-if="!loading && items.length === 0"><div class="dk-empty">مفيش إشعارات.</div></template>
                        <template x-for="n in items" :key="n.id">
                            <button type="button" class="dk-ni" :class="n.is_read ? '' : 'dk-unread'" @click="onClickItem(n)">
                                <span style="display:block;font-weight:700" x-text="n.title"></span>
                                <span style="display:block;font-size:12px;color:#6B7A89" x-text="n.message"></span>
                            </button>
                        </template>
                    </div>
                </div>
            @endif

            <div class="dk-pop">
                <button type="button" class="dk-userbtn" aria-label="قائمة المستخدم" @click="open = open === 'user' ? null : 'user'">
                    <span class="dk-avatar">
                        @if($dkUser && $dkUser->profile_image)
                            <img src="{{ asset('storage/' . $dkUser->profile_image) }}" alt="">
                        @else
                            {{ $dkInitials }}
                        @endif
                    </span>
                    <span class="dk-uname">{{ $dkUser?->name }}</span>
                    <i class="fas fa-chevron-down" style="font-size:10px"></i>
                </button>
                <div class="dk-menu" x-cloak x-show="open === 'user'" role="menu" aria-label="قائمة المستخدم">
                    <span class="dk-mh">{{ $dkUser?->name }} · مدرّب</span>
                    @foreach($dkUserMenu as $q)
                        <a role="menuitem" href="{{ $q[1] }}">{{ $q[0] }}</a>
                    @endforeach
                    <hr>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" role="menuitem">تسجيل الخروج</button></form>
                </div>
            </div>
        </div>

        {{-- شريط الأدوات: مجموعات بعناوين، وكل زرار ظاهر على طول --}}
        <nav class="dk-ribbon" aria-label="أدوات المدرّب">
            @foreach($dkGroups as $g)
                <div class="dk-group" role="group" aria-label="{{ $g['label'] }}">
                    <div class="dk-gbtns">
                        @foreach($g['buttons'] as $b)
                            @if(! empty($b['menu']) && ! empty($b['url']))
                                {{-- زرار مقسوم: الضغطة على الزرار بتفتح الصفحة، والسهم بيفتح القائمة --}}
                                <div class="dk-pop dk-split {{ $dkIsOn($b) ? 'is-on' : '' }}">
                                    <a href="{{ $b['url'] }}" class="dk-rbtn {{ $dkIsOn($b) ? 'is-on' : '' }}" @if($dkIsOn($b)) aria-current="page" @endif>
                                        <i class="fas {{ $b['icon'] }}"></i><span>{{ $b['label'] }}</span>
                                    </a>
                                    <button type="button" class="dk-splitcar" aria-label="باقي صفحات {{ $b['label'] }}" @click="open = open === 'm-{{ $loop->parent->index }}-{{ $loop->index }}' ? null : 'm-{{ $loop->parent->index }}-{{ $loop->index }}'"><i class="fas fa-caret-down"></i></button>
                                    <div class="dk-menu" x-cloak x-show="open === 'm-{{ $loop->parent->index }}-{{ $loop->index }}'" role="menu" aria-label="{{ $b['label'] }}">
                                        @foreach($b['menu'] as $item)
                                            <a role="menuitem" href="{{ $item[1] }}">{{ $item[0] }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            @elseif(! empty($b['menu']))
                                <div class="dk-pop">
                                    <button type="button" class="dk-rbtn {{ $dkIsOn($b) ? 'is-on' : '' }}" @click="open = open === 'm-{{ $loop->parent->index }}-{{ $loop->index }}' ? null : 'm-{{ $loop->parent->index }}-{{ $loop->index }}'">
                                        <i class="fas {{ $b['icon'] }}"></i><span>{{ $b['label'] }} <i class="fas fa-caret-down dk-car"></i></span>
                                    </button>
                                    <div class="dk-menu" x-cloak x-show="open === 'm-{{ $loop->parent->index }}-{{ $loop->index }}'" role="menu" aria-label="{{ $b['label'] }}">
                                        @foreach($b['menu'] as $item)
                                            <a role="menuitem" href="{{ $item[1] }}">{{ $item[0] }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <a href="{{ $b['url'] }}" class="dk-rbtn {{ $dkIsOn($b) ? 'is-on' : '' }}" @if($dkIsOn($b)) aria-current="page" @endif>
                                    <i class="fas {{ $b['icon'] }}"></i><span>{{ $b['label'] }}</span>
                                    @if($b['count'] > 0)<b class="dk-cnt">{{ $b['count'] > 99 ? '99+' : $b['count'] }}</b>@endif
                                </a>
                            @endif
                        @endforeach
                    </div>
                    <div class="dk-gname">{{ $g['label'] }}</div>
                </div>
            @endforeach
        </nav>
    </header>

    <main class="dk-page">
        @if(session('success'))
            <div class="dk-alert dk-ok" role="status"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="dk-alert dk-err" role="alert"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
        @endif
        @php($dkBody = trim($__env->yieldContent('content')))
        @if(trim($__env->yieldContent('header')) !== '' && ! preg_match('/<h1\b/i', $dkBody))
            <div class="dk-h1row"><h1>@yield('header')</h1></div>
        @endif
        {!! $dkBody !!}
    </main>

    @stack('scripts')

    <script>
        window.__navNotifications = window.__navNotifications || function () {
            return {
                open: false, loading: false, unreadCount: 0, items: [],
                async refresh() {
                    try {
                        this.loading = true;
                        const res = await fetch(`{{ route('nav-notifications.recent') }}`, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        this.unreadCount = Number(data.unread_count || 0);
                        this.items = Array.isArray(data.items) ? data.items : [];
                    } catch (e) { /* silent */ } finally { this.loading = false; }
                },
                toggle() { this.open = !this.open; if (this.open) this.refresh(); },
                async markAllRead() {
                    try {
                        await fetch(`{{ route('nav-notifications.mark-all-read') }}`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, body: JSON.stringify({}) });
                    } catch (e) { /* silent */ }
                    await this.refresh();
                },
                async onClickItem(n) {
                    try {
                        if (n && n.id && !n.is_read) {
                            await fetch(`{{ url('/api/nav-notifications') }}/${n.id}/mark-read`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, body: JSON.stringify({}) });
                        }
                    } catch (e) { /* silent */ }
                    if (n && n.action_url) { window.location.href = n.action_url; }
                },
                init() { this.refresh(); setInterval(() => this.refresh(), 30000); }
            }
        };
    </script>
</body>
</html>
