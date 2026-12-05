<?php

namespace App\Domains\Offline\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * حركة في نقاط الالتزام. الحركات المحسوبة (غياب/تأخير/مهمة) ليها مصدر وبتتزامن مع الأصل؛
 * اليدوية (bonus/deduction) مالهاش مصدر ومش بتتلمس أوتوماتيك.
 */
class CohortDisciplineEvent extends Model
{
    protected $fillable = [
        'offline_course_group_id', 'student_id', 'kind', 'points', 'source_type', 'source_id',
        'note', 'created_by', 'occurred_at', 'notified_at',
    ];

    protected $casts = ['occurred_at' => 'datetime', 'notified_at' => 'datetime', 'points' => 'integer'];

    public const DERIVED = ['absent', 'late', 'task_missed', 'task_late', 'team_excluded'];

    public const LABELS = [
        'absent' => 'غياب', 'late' => 'تأخير', 'task_missed' => 'مهمة ماتسلّمتش', 'task_late' => 'مهمة اتسلّمت متأخر',
        'team_excluded' => 'ماشاركش في مهمة الفريق', 'bonus' => 'مكافأة', 'deduction' => 'خصم يدوي',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function label(): string
    {
        return self::LABELS[$this->kind] ?? $this->kind;
    }
}
