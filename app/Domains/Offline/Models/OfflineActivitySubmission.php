<?php

namespace App\Domains\Offline\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class OfflineActivitySubmission extends Model
{
    protected $fillable = [
        'activity_id',
        'student_id',
        'submission_content',
        'attachments',
        'submitted_at',
        'score',
        'feedback',
        'graded_by',
        'graded_at',
        'status',
        'team_id',
        'member_scores',
    ];

    protected $casts = [
        'attachments' => 'array',
        'submitted_at' => 'datetime',
        'graded_at' => 'datetime',
        'member_scores' => 'array',
    ];

    /**
     * علاقة مع النشاط
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(OfflineActivity::class, 'activity_id');
    }

    /**
     * علاقة مع الطالب
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * علاقة مع المصحح
     */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    public function team(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CohortTeam::class, 'team_id');
    }

    /** العضو ده اتعلّم عليه إنه ماشاركش في مهمة الفريق؟ */
    public function memberExcluded(int $userId): bool
    {
        return (bool) data_get($this->member_scores, $userId.'.excluded', false);
    }
}
