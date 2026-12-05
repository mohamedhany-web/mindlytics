<?php

namespace App\Domains\Offline\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CohortWarning extends Model
{
    protected $fillable = [
        'offline_course_group_id', 'student_id', 'level', 'reason', 'metrics', 'notified_at', 'whatsapp_status',
        'resolved_at', 'resolved_by', 'resolution', 'resolution_note',
    ];

    protected $casts = ['metrics' => 'array', 'notified_at' => 'datetime', 'resolved_at' => 'datetime'];

    public const LEVELS = ['notice' => 1, 'warning' => 2, 'at_risk' => 3];

    public const LABELS = ['notice' => 'تنبيه', 'warning' => 'إنذار', 'at_risk' => 'في خطر'];

    public const RESOLUTIONS = ['contacted' => 'اتكلمنا معاه', 'cleared' => 'اتحلّت', 'certificate_hold' => 'الشهادة متوقفة'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(OfflineCourseGroup::class, 'offline_course_group_id');
    }

    public function label(): string
    {
        return self::LABELS[$this->level] ?? $this->level;
    }
}
