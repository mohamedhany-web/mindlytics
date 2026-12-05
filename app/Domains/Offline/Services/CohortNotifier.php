<?php

namespace App\Domains\Offline\Services;

use App\Domains\Messaging\Services\WhatsAppService;
use App\Domains\Offline\Models\CohortDisciplineEvent;
use App\Domains\Offline\Models\CohortWarning;
use App\Domains\Offline\Models\OfflineCourseGroup;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/**
 * تنبيهات إدارة الطلاب: إشعار جوّه المنصة دايماً، وواتساب للطالب لو مفعّل (config cohort.whatsapp_enabled).
 * أي فشل في الإرسال بيتسجّل في اللوج ومايوقفش الحفظ.
 */
class CohortNotifier
{
    public function event(OfflineCourseGroup $group, CohortDisciplineEvent $ev): void
    {
        $student = User::find($ev->student_id);
        if (! $student) {
            return;
        }
        $course = optional($group->course)->title ?? '';
        $pts = $ev->points > 0 ? '+'.$ev->points : (string) $ev->points;
        $title = match ($ev->kind) {
            'absent' => 'اتسجّل عليك غياب',
            'late' => 'اتسجّل عليك تأخير',
            'task_missed' => 'مهمة ماتسلّمتش',
            'task_late' => 'مهمة اتسلّمت متأخر',
            'team_excluded' => 'ماشاركتش في مهمة الفريق',
            'bonus' => 'مكافأة التزام',
            default => 'تعديل في نقاط الالتزام',
        };
        $msg = $title.': '.($ev->note ?: '').' ('.$pts.' نقطة) — '.$course;
        $this->inApp($student->id, $title, $msg, $this->studentUrl($group), 'شوف التزامك', $ev->points < 0 ? 'high' : 'normal',
            ['cohort_group_id' => $group->id, 'event_id' => $ev->id]);
        if (in_array($ev->kind, ['absent', 'task_missed', 'team_excluded'], true)) {
            $this->whatsapp($student, "مرحباً {$student->name}، {$msg}. تابع التزامك من المنصة.");
        }
    }

    public function warning(OfflineCourseGroup $group, CohortWarning $w): void
    {
        $student = User::find($w->student_id);
        if (! $student) {
            return;
        }
        $course = optional($group->course)->title ?? '';
        $label = $w->label();
        $studentText = match ($w->level) {
            'notice' => "تنبيه التزام في {$course}: {$w->reason}. حاول تلتزم بالحضور والمهام.",
            'warning' => "إنذار في {$course}: {$w->reason}. لو استمر الوضع هيأثر على تقييمك وشهادتك.",
            default => "وضعك في {$course} «في خطر»: {$w->reason}. الإدارة هتراجع استحقاقك للشهادة.",
        };
        $this->inApp($student->id, $label.' — '.$course, $studentText, $this->studentUrl($group), 'شوف التزامك', $w->level === 'notice' ? 'normal' : 'high',
            ['cohort_group_id' => $group->id, 'warning_id' => $w->id]);
        $wa = $this->whatsapp($student, "مرحباً {$student->name}، {$studentText}");

        if (in_array($w->level, ['warning', 'at_risk'], true)) {
            $instructorId = $group->instructor_id ?: optional($group->course)->instructor_id;
            if ($instructorId) {
                $this->inApp((int) $instructorId, "{$label}: {$student->name}", "{$student->name} في {$group->name}: {$w->reason}",
                    $this->instructorStudentUrl($group, $student->id), 'افتح ملف الطالب', 'high', ['cohort_group_id' => $group->id, 'warning_id' => $w->id], 'instructor');
            }
        }
        if ($w->level === 'at_risk') {
            foreach ($this->admins() as $admin) {
                $this->inApp($admin->id, "طالب في خطر: {$student->name}", "{$student->name} — {$course} / {$group->name}: {$w->reason}. محتاج قرار في الشهادة.",
                    Route::has('admin.cohorts.index') ? route('admin.cohorts.index') : null, 'مراجعة', 'high', ['cohort_group_id' => $group->id, 'warning_id' => $w->id], 'admin');
            }
        }
        $w->forceFill(['notified_at' => now(), 'whatsapp_status' => $wa])->save();
    }

    /** تذكير بيتبعت مرة واحدة بس لكل مفتاح. بيرجع false لو اتبعت قبل كده. */
    public function once(string $key, callable $send): bool
    {
        $inserted = DB::table('cohort_alerts_sent')->insertOrIgnore(['alert_key' => mb_substr($key, 0, 191), 'sent_at' => now()]);
        if (! $inserted) {
            return false;
        }
        $send();

        return true;
    }

    public function inApp(int $userId, string $title, string $message, ?string $url, ?string $actionText, string $priority = 'normal', array $data = [], string $audience = 'student'): void
    {
        try {
            Notification::create([
                'user_id' => $userId,
                'title' => mb_substr($title, 0, 250),
                'message' => $message,
                'type' => $priority === 'high' ? 'warning' : 'reminder',
                'priority' => $priority,
                'target_type' => 'individual',
                'target_id' => $userId,
                'audience' => $audience,
                'action_url' => $url,
                'action_text' => $actionText,
                'data' => $data + ['source' => 'cohort'],
            ]);
        } catch (\Throwable $e) {
            Log::warning('Cohort in-app notification failed', ['user_id' => $userId, 'error' => $e->getMessage()]);
        }
    }

    /** بيرجع حالة الإرسال: disabled | no_phone | sent | failed */
    public function whatsapp(User $student, string $text): string
    {
        if (! config('cohort.whatsapp_enabled')) {
            return 'disabled';
        }
        if (! $student->phone) {
            return 'no_phone';
        }
        try {
            $result = app(WhatsAppService::class)->sendStudentMessage($student, $text, 'academic');

            return (is_array($result) && ($result['success'] ?? false) === false) ? 'failed' : 'sent';
        } catch (\Throwable $e) {
            Log::warning('Cohort WhatsApp failed', ['student_id' => $student->id, 'error' => $e->getMessage()]);

            return 'failed';
        }
    }

    public function admins()
    {
        return User::whereIn('role', ['admin', 'super_admin'])->where('is_active', true)->get(['id', 'name']);
    }

    public function studentUrl(OfflineCourseGroup $group): ?string
    {
        return Route::has('student.cohort.show') ? route('student.cohort.show', $group) : null;
    }

    public function instructorStudentUrl(OfflineCourseGroup $group, int $studentId): ?string
    {
        return Route::has('instructor.cohorts.students.show') ? route('instructor.cohorts.students.show', [$group, $studentId]) : null;
    }
}
