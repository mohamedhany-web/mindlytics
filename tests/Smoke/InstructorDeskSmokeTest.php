<?php

namespace Tests\Smoke;

use App\Domains\Learning\Mail\CourseEnrollmentActivatedMail;
use App\Domains\Learning\Models\AdvancedCourse;
use App\Domains\Learning\Models\CourseSection;
use App\Domains\Learning\Models\CurriculumItem;
use App\Domains\Learning\Models\Lecture;
use App\Domains\Learning\Models\StudentCourseEnrollment;
use App\Domains\Offline\Models\OfflineCourse;
use App\Domains\Scholarship\Models\ScholarshipGroup;
use App\Domains\Scholarship\Models\ScholarshipProgram;
use App\Domains\Scholarship\Models\ScholarshipRegistration;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * حماية حساب المدرّب أثناء إعادة التصميم (كل شيء يُتراجع عنه بعد الاختبار).
 *
 * الجزء الأول: سلوك موجود لازم يفضل زي ما هو (المنحة، الظهور، الصلاحيات، منهج الأدمن، الإشعارات).
 * الجزء الثاني: قواعد الواجهة الجديدة (الأسعار مخفية، الرئيسية والقوائم، الطلاب المخفيين).
 */
class InstructorDeskSmokeTest extends SmokeTestCase
{
    /* ------------------------------------------------------------------ */
    /*  الجزء الأول: سلوك موجود                                            */
    /* ------------------------------------------------------------------ */

    public function test_course_pages_open_for_owner_and_stay_closed_for_another_instructor(): void
    {
        $owner = $this->user('instructor');
        $other = $this->user('instructor');
        $course = $this->course($owner);
        $lecture = $this->lecture($course, $owner);

        foreach ([
            "/instructor/courses/{$course->id}",
            "/instructor/courses/{$course->id}/curriculum",
            "/instructor/lectures/{$lecture->id}",
            "/instructor/lectures/{$lecture->id}/edit",
        ] as $uri) {
            $this->actingAs($owner)->get($uri)->assertOk();
        }

        foreach ([
            "/instructor/courses/{$course->id}",
            "/instructor/courses/{$course->id}/curriculum",
        ] as $uri) {
            $status = $this->actingAs($other)->get($uri)->status();
            $this->assertContains($status, [403, 404], "{$uri} opened for another instructor ({$status})");
        }
    }

    public function test_scholarship_cycle_through_instructor_routes(): void
    {
        Mail::fake();
        $instructor = $this->user('instructor');
        $student = $this->user('student');
        $course = $this->course($instructor);
        $program = ScholarshipProgram::create([
            'name' => 'Smoke Scholarship '.Str::random(5), 'instructor_id' => $instructor->id,
            'advanced_course_id' => $course->id, 'is_active' => true,
        ]);
        $registration = ScholarshipRegistration::create([
            'scholarship_program_id' => $program->id, 'user_id' => $student->id,
            'status' => ScholarshipRegistration::STATUS_REGISTERED, 'registered_at' => now(),
        ]);

        $this->actingAs($instructor)->get('/instructor/scholarships')->assertOk()->assertSee($program->name);
        $this->actingAs($instructor)->get("/instructor/scholarships/{$program->id}")->assertOk();
        $this->actingAs($instructor)->get('/instructor/scholarships/students')->assertOk();

        // مدرّب تاني مايقدرش يفعّل
        $stranger = $this->user('instructor');
        $this->assertContains(
            $this->actingAs($stranger)->post("/instructor/scholarships/registrations/{$registration->id}/activate")->status(),
            [403, 404]
        );
        $this->assertSame(ScholarshipRegistration::STATUS_REGISTERED, $registration->fresh()->status);

        // التفعيل: اشتراك نشط مجاني من نوع منحة + إيميل
        $this->actingAs($instructor)->post("/instructor/scholarships/registrations/{$registration->id}/activate")->assertRedirect();
        $registration->refresh();
        $this->assertSame(ScholarshipRegistration::STATUS_ACTIVATED, $registration->status);
        $enrollment = StudentCourseEnrollment::where('user_id', $student->id)->where('advanced_course_id', $course->id)->firstOrFail();
        $this->assertSame('active', $enrollment->status);
        $this->assertSame('scholarship', $enrollment->enrollment_type);
        $this->assertEquals(0, (float) $enrollment->final_price);
        $this->assertSame($enrollment->id, $registration->student_course_enrollment_id);
        Mail::assertSent(CourseEnrollmentActivatedMail::class);

        // الإيقاف: الاشتراك يتوقف والتسجيل يفضل
        $this->actingAs($instructor)->post("/instructor/scholarships/registrations/{$registration->id}/deactivate")->assertRedirect();
        $this->assertSame(ScholarshipRegistration::STATUS_DEACTIVATED, $registration->fresh()->status);
        $this->assertSame('suspended', $enrollment->fresh()->status);

        // الرفض
        $this->actingAs($instructor)->post("/instructor/scholarships/registrations/{$registration->id}/reject", ['notes' => 'smoke'])->assertRedirect();
        $this->assertSame(ScholarshipRegistration::STATUS_REJECTED, $registration->fresh()->status);
    }

    public function test_section_limited_to_a_scholarship_group_reaches_only_its_members(): void
    {
        $instructor = $this->user('instructor');
        $member = $this->user('student');
        $outsider = $this->user('student');
        $course = $this->course($instructor);
        $program = ScholarshipProgram::create([
            'name' => 'Smoke Group Program '.Str::random(5), 'instructor_id' => $instructor->id,
            'advanced_course_id' => $course->id, 'is_active' => true,
        ]);
        $course->forceFill(['is_scholarship_only' => true, 'scholarship_program_id' => $program->id])->save();
        $group = ScholarshipGroup::create(['scholarship_program_id' => $program->id, 'name' => 'Smoke G', 'created_by' => $instructor->id]);
        $group->members()->attach($member->id);

        $this->actingAs($instructor)->postJson("/instructor/courses/{$course->id}/sections", ['title' => 'Smoke Restricted'])->assertOk();
        $section = CourseSection::where('advanced_course_id', $course->id)->firstOrFail();
        $lecture = $this->lecture($course, $instructor);
        $this->actingAs($instructor)->postJson("/instructor/sections/{$section->id}/items", ['item_type' => 'App\\Models\\Lecture', 'item_id' => $lecture->id])->assertOk();

        $this->actingAs($instructor)->putJson("/instructor/sections/{$section->id}/visibility", [
            'visibility_scope' => 'groups', 'visible_group_ids' => [$group->id],
        ])->assertOk()->assertJson(['success' => true]);
        $this->assertSame('groups', $section->fresh()->visibility_scope);

        foreach ([$member, $outsider] as $student) {
            StudentCourseEnrollment::forceCreate(['user_id' => $student->id, 'advanced_course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now(), 'activated_at' => now(), 'progress' => 0]);
        }
        $this->actingAs($member)->get("/my-courses/{$course->id}/learn")->assertOk()->assertSee($lecture->title);
        $this->actingAs($outsider)->get("/my-courses/{$course->id}/learn")->assertOk()->assertDontSee($lecture->title);
    }

    public function test_admin_curriculum_builder_still_renders(): void
    {
        $admin = $this->user('super_admin');
        $course = $this->course($this->user('instructor'));

        $this->actingAs($admin)->get("/admin/advanced-courses/{$course->id}/curriculum")->assertOk();
        $this->actingAs($admin)->get('/admin/curriculum')->assertOk();
    }

    public function test_opening_create_screens_writes_nothing_and_notifies_nobody(): void
    {
        $instructor = $this->user('instructor');
        $course = $this->course($instructor);
        $lectures = Lecture::count();
        $notifications = Notification::count();

        $this->actingAs($instructor)->get("/instructor/lectures/create?course_id={$course->id}")->assertOk();
        $this->actingAs($instructor)->get("/instructor/assignments/create?course_id={$course->id}")->assertOk();
        $this->actingAs($instructor)->get("/instructor/exams/create?course_id={$course->id}")->assertOk();

        $this->assertSame($lectures, Lecture::count());
        $this->assertSame($notifications, Notification::count());
    }

    /* ------------------------------------------------------------------ */
    /*  الجزء الثاني: قواعد الواجهة الجديدة                                 */
    /* ------------------------------------------------------------------ */

    public function test_instructor_pages_never_show_course_prices(): void
    {
        $instructor = $this->user('instructor');
        $course = $this->course($instructor, 4321.75);
        $offline = OfflineCourse::forceCreate([
            'title' => 'Smoke Offline '.Str::random(5), 'instructor_id' => $instructor->id,
            'max_students' => 20, 'status' => 'active', 'price' => 6789.25,
        ]);

        foreach ([
            '/dashboard',
            '/instructor/courses',
            "/instructor/courses/{$course->id}",
            '/instructor/offline-courses',
            "/instructor/offline-courses/{$offline->id}",
        ] as $uri) {
            $html = $this->actingAs($instructor)->get($uri)->assertOk()->getContent();
            $this->assertStringNotContainsString('4,321.75', $html, "price shown on {$uri}");
            $this->assertStringNotContainsString('4321.75', $html, "price shown on {$uri}");
            $this->assertStringNotContainsString('6,789.25', $html, "price shown on {$uri}");
            $this->assertStringNotContainsString('6789.25', $html, "price shown on {$uri}");
        }
    }

    public function test_desk_home_shows_work_queue_and_uses_the_new_frame(): void
    {
        $instructor = $this->user('instructor');
        $course = $this->course($instructor);

        $this->actingAs($instructor)->get('/dashboard')->assertOk()
            ->assertSee('data-desk-frame', false)
            ->assertSee('مستني منك')
            ->assertSee($course->title);

        // الإطار الجديد على صفحات المدرّب القديمة كمان
        $this->actingAs($instructor)->get('/instructor/lectures')->assertOk()->assertSee('data-desk-frame', false);
        $this->actingAs($instructor)->get("/instructor/courses/{$course->id}/curriculum")->assertOk()->assertSee('data-desk-frame', false);
    }

    public function test_new_frame_keeps_every_link_from_the_old_sidebar(): void
    {
        $instructor = $this->user('instructor');
        $html = $this->actingAs($instructor)->get('/dashboard')->assertOk()->getContent();

        foreach ([
            'dashboard', 'instructor.courses.index', 'instructor.offline-courses.index', 'instructor.online-group-courses.index',
            'instructor.lectures.index', 'instructor.assignments.index', 'instructor.exams.index', 'instructor.question-banks.index',
            'instructor.groups.index', 'instructor.attendance.index', 'instructor.calendar', 'instructor.tasks.index',
            'instructor.management-requests.index', 'instructor.scholarships.students.index', 'instructor.agreements.index',
            'instructor.transfer-account.index', 'instructor.withdrawals.index', 'instructor.personal-branding.edit',
            'instructor.portfolio.index', 'instructor.profile', 'logout',
        ] as $name) {
            $this->assertStringContainsString('"'.route($name).'"', $html, "link to {$name} is missing from the new frame");
        }
    }

    public function test_hidden_enrollments_are_not_counted_on_the_desk(): void
    {
        $instructor = $this->user('instructor');
        $course = $this->course($instructor);
        $visible = $this->user('student');
        $hidden = $this->user('student');
        StudentCourseEnrollment::forceCreate(['user_id' => $visible->id, 'advanced_course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now(), 'activated_at' => now(), 'progress' => 0]);
        StudentCourseEnrollment::forceCreate(['user_id' => $hidden->id, 'advanced_course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now(), 'activated_at' => now(), 'progress' => 0, 'hide_from_instructor' => true]);

        $this->actingAs($instructor)->get('/dashboard')->assertOk()
            ->assertSee('data-course-students="'.$course->id.':1"', false);
    }

    public function test_grading_queue_lists_pending_work_and_grades_in_place(): void
    {
        $instructor = $this->user('instructor');
        $student = $this->user('student');
        $course = $this->course($instructor);
        $assignment = \App\Domains\Learning\Models\Assignment::forceCreate([
            'advanced_course_id' => $course->id, 'teacher_id' => $instructor->id, 'title' => 'Smoke Assignment '.Str::random(5),
            'due_date' => now()->addDay(), 'max_score' => 50, 'status' => 'published',
        ]);
        $submission = \App\Domains\Learning\Models\AssignmentSubmission::forceCreate([
            'assignment_id' => $assignment->id, 'student_id' => $student->id, 'content' => 'إجابة الطالب التجريبية', 'submitted_at' => now()->subHour(), 'status' => 'submitted',
        ]);

        $this->actingAs($instructor)->get('/instructor/grading')->assertOk()
            ->assertSee($student->name)->assertSee('إجابة الطالب التجريبية')
            ->assertSee(route('instructor.assignments.grade', [$assignment, $submission]), false);

        // الصفحة الرئيسية بتودّي للطابور بفلتر الواجب
        $this->actingAs($instructor)->get('/dashboard')->assertOk()
            ->assertSee(route('instructor.grading.index', ['assignment' => $assignment->id]), false);

        // مدرّب تاني مايشوفش التسليم
        $this->actingAs($this->user('instructor'))->get('/instructor/grading')->assertOk()->assertDontSee('إجابة الطالب التجريبية');

        // الحفظ من الطابور بيروح لنفس راوت التصحيح الموجود
        $this->actingAs($instructor)->from('/instructor/grading')
            ->post(route('instructor.assignments.grade', [$assignment, $submission]), ['score' => 42, 'feedback' => 'كويس', 'status' => 'graded'])
            ->assertRedirect('/instructor/grading');
        $submission->refresh();
        $this->assertSame(42, $submission->score);
        $this->assertNotNull($submission->graded_at);
        $this->actingAs($instructor)->get('/instructor/grading')->assertOk()->assertDontSee('إجابة الطالب التجريبية');
    }

    public function test_home_offers_one_click_scholarship_activation(): void
    {
        $instructor = $this->user('instructor');
        $student = $this->user('student');
        $course = $this->course($instructor);
        $program = ScholarshipProgram::create(['name' => 'Smoke Home Program '.Str::random(4), 'instructor_id' => $instructor->id, 'advanced_course_id' => $course->id, 'is_active' => true]);
        $registration = ScholarshipRegistration::create(['scholarship_program_id' => $program->id, 'user_id' => $student->id, 'status' => 'registered', 'registered_at' => now()]);

        $this->actingAs($instructor)->get('/dashboard')->assertOk()
            ->assertSee($student->name)
            ->assertSee(route('instructor.scholarships.registrations.activate', $registration), false);
    }

    public function test_content_list_filters_items_across_courses(): void
    {
        $instructor = $this->user('instructor');
        $course = $this->course($instructor);
        $this->actingAs($instructor)->postJson("/instructor/courses/{$course->id}/sections", ['title' => 'Smoke Unit'])->assertOk();
        $section = CourseSection::where('advanced_course_id', $course->id)->firstOrFail();
        $lecture = $this->lecture($course, $instructor);
        $this->actingAs($instructor)->postJson("/instructor/sections/{$section->id}/items", ['item_type' => 'App\\Models\\Lecture', 'item_id' => $lecture->id])->assertOk();

        $this->actingAs($instructor)->get('/instructor/content')->assertOk()->assertSee($lecture->title)->assertSee('Smoke Unit');
        $this->actingAs($instructor)->get('/instructor/content?type=assignment')->assertOk()->assertDontSee($lecture->title);
        $this->actingAs($instructor)->get('/instructor/content?q='.urlencode($lecture->title))->assertOk()->assertSee($lecture->title);

        // محتوى مدرّب تاني مايظهرش
        $this->actingAs($this->user('instructor'))->get('/instructor/content')->assertOk()->assertDontSee($lecture->title);
        $this->assertSame('App\\Models\\Lecture', CurriculumItem::where('item_id', $lecture->id)->value('item_type'));
    }

    public function test_course_description_saves_only_whitelisted_fields(): void
    {
        $owner = $this->user('instructor');
        $course = $this->course($owner, 1500);
        $title = $course->title;

        $this->actingAs($owner)->put("/instructor/courses/{$course->id}/description", [
            'hook' => 'جملة تشدّ الطالب',
            'description' => 'وصف الكورس من المدرّب',
            'what_you_learn' => "هتتعلم كذا\nوكذا",
            'skills' => ['Python', '', 'SQL'],
            // حاجات مش من حقه، لازم تتجاهل
            'title' => 'عنوان متغيّر', 'price' => 1, 'is_active' => 0, 'instructor_id' => $this->user('instructor')->id,
        ])->assertRedirect();

        $course->refresh();
        $this->assertSame('وصف الكورس من المدرّب', $course->description);
        $this->assertSame('جملة تشدّ الطالب', $course->hook);
        $this->assertSame(['Python', 'SQL'], $course->skills);
        $this->assertSame($title, $course->title);
        $this->assertEquals(1500, (float) $course->price);
        $this->assertTrue((bool) $course->is_active);
        $this->assertSame($owner->id, (int) $course->instructor_id);

        $stranger = $this->user('instructor');
        $status = $this->actingAs($stranger)->put("/instructor/courses/{$course->id}/description", ['description' => 'x'])->status();
        $this->assertContains($status, [403, 404]);
        $this->assertSame('وصف الكورس من المدرّب', $course->fresh()->description);
    }

    public function test_course_record_tabs_render_and_core_changes_go_to_admin_as_a_request(): void
    {
        $owner = $this->user('instructor');
        $course = $this->course($owner, 999);
        $this->lecture($course, $owner);

        foreach (['', '?tab=description', '?tab=students'] as $q) {
            $this->actingAs($owner)->get("/instructor/courses/{$course->id}{$q}")
                ->assertOk()->assertSee('data-course-record', false)->assertDontSee('999');
        }
        $this->actingAs($owner)->get("/instructor/courses/{$course->id}?tab=description")
            ->assertSee('name="description"', false)->assertDontSee('name="price"', false)->assertDontSee('name="title"', false);

        $this->actingAs($owner)->post('/instructor/management-requests', [
            'subject' => "طلب تعديل البيانات الأساسية: {$course->title} (#{$course->id})",
            'message' => 'عايز أغيّر اسم الكورس',
        ])->assertRedirect();
        $this->assertDatabaseHas('instructor_requests', ['instructor_id' => $owner->id, 'status' => 'pending']);
        $this->assertSame($course->title, $course->fresh()->title);
    }

    public function test_curriculum_builder_keeps_its_tools_inside_the_course_record(): void
    {
        $owner = $this->user('instructor');
        $course = $this->course($owner);
        $html = $this->actingAs($owner)->get("/instructor/courses/{$course->id}/curriculum")->assertOk()->getContent();

        $this->assertStringContainsString('data-course-record', $html);
        foreach (['sectionModal', 'lectureModal', 'examModal', 'assignmentModal', 'itemModal', 'sections-container'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $html, "missing #{$id}");
        }
        $this->assertStringContainsString('function showAddSectionModal', $html);
    }

    public function test_create_and_edit_forms_keep_their_fields_and_preselect_the_course(): void
    {
        $owner = $this->user('instructor');
        $course = $this->course($owner);
        $lecture = $this->lecture($course, $owner);
        $assignment = \App\Domains\Learning\Models\Assignment::forceCreate([
            'advanced_course_id' => $course->id, 'teacher_id' => $owner->id, 'title' => 'Smoke Assignment '.Str::random(5),
            'due_date' => now()->addDay(), 'max_score' => 50, 'status' => 'draft',
        ]);
        $exam = \App\Domains\Learning\Models\AdvancedExam::forceCreate([
            'advanced_course_id' => $course->id, 'title' => 'Smoke Exam '.Str::random(5), 'duration_minutes' => 30,
            'total_marks' => 10, 'passing_marks' => 5, 'is_active' => false, 'created_by' => $owner->id,
        ]);
        $selected = '/value="'.$course->id.'"\s+selected/';

        $forms = [
            "/instructor/lectures/create?course_id={$course->id}" => ['course_id', 'title', 'scheduled_at', 'duration_minutes', 'video_platform', 'recording_url'],
            "/instructor/assignments/create?advanced_course_id={$course->id}" => ['advanced_course_id', 'title', 'max_score'],
            "/instructor/exams/create?advanced_course_id={$course->id}" => ['advanced_course_id', 'title', 'duration_minutes'],
        ];
        foreach ($forms as $uri => $names) {
            $html = $this->actingAs($owner)->get($uri)->assertOk()->getContent();
            $this->assertStringContainsString('data-form-head', $html, $uri);
            $this->assertStringContainsString(route('instructor.courses.show', $course), $html, "{$uri} should link back to the course file");
            $this->assertMatchesRegularExpression($selected, $html, "{$uri} should preselect the course");
            foreach ($names as $name) {
                $this->assertStringContainsString('name="'.$name.'"', $html, "{$uri} lost field {$name}");
            }
        }

        foreach ([
            "/instructor/lectures/{$lecture->id}/edit",
            "/instructor/assignments/{$assignment->id}/edit",
            "/instructor/exams/{$exam->id}/edit",
        ] as $uri) {
            $html = $this->actingAs($owner)->get($uri)->assertOk()->getContent();
            $this->assertStringContainsString('data-form-head', $html, $uri);
            $this->assertStringContainsString(route('instructor.courses.show', $course), $html, "{$uri} should link back to the course file");
            $this->assertStringContainsString('name="title"', $html, $uri);
        }
    }

    /* ------------------------------------------------------------------ */

    private function user(string $role): User
    {
        return User::forceCreate([
            'name' => "Smoke {$role} ".Str::random(4), 'email' => 'smoke-'.$role.'-'.Str::lower(Str::random(8)).'@example.test',
            'phone' => '+2010'.random_int(10000000, 99999999), 'password' => Hash::make('password'), 'role' => $role, 'is_active' => true,
        ]);
    }

    private function course(User $instructor, float $price = 0): AdvancedCourse
    {
        return AdvancedCourse::forceCreate([
            'title' => 'Smoke Course '.Str::random(6), 'instructor_id' => $instructor->id, 'price' => $price,
            'is_active' => true, 'is_free' => $price <= 0, 'is_scholarship_only' => false,
        ]);
    }

    private function lecture(AdvancedCourse $course, User $instructor): Lecture
    {
        return Lecture::forceCreate([
            'course_id' => $course->id, 'instructor_id' => $instructor->id, 'title' => 'Smoke Lecture '.Str::random(6),
            'scheduled_at' => now()->subDay(), 'duration_minutes' => 30, 'status' => 'completed',
        ]);
    }
}
