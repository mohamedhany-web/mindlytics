<?php

/**
 * إدارة طلاب الدفعات: الإعدادات الافتراضية لنقاط الالتزام والإنذارات.
 * كل جروب يقدر يغيّرها في offline_course_groups.discipline_policy (JSON بنفس المفاتيح).
 */
return [
    'base_points' => 100,

    // الخصم (بالسالب) لكل حالة
    'points' => [
        'absent' => -10,
        'late' => -3,
        'task_missed' => -10,
        'task_late' => -3,
        'team_excluded' => -10,
    ],

    // حدود الإنذارات المتدرّجة
    'warnings' => [
        'notice' => ['absences' => 2],
        'warning' => ['absences' => 3, 'score_below' => 70],
        'at_risk' => ['absence_rate' => 0.25, 'min_sessions' => 4, 'score_below' => 50],
    ],

    // بعد كام ساعة من نهاية السيشن من غير تسجيل حضور نبلّغ الإدارة
    'attendance_escalate_hours' => 24,

    // الحركات الأقدم من كده ماتتبعتش إشعار (عشان أول تشغيل مايغرّقش الطلاب بإشعارات قديمة)
    'notify_window_days' => 3,

    // واتساب للطالب: مقفول لحد ما قالب الرسالة يتأكد مع Meta
    'whatsapp_enabled' => (bool) env('COHORT_WHATSAPP_ENABLED', false),
];
