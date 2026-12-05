<?php

namespace App\Domains\Offline\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** فريق جوّه جروب الدفعة، وله قائد. */
class CohortTeam extends Model
{
    protected $fillable = ['offline_course_group_id', 'name', 'leader_id', 'color', 'created_by'];

    public const COLORS = ['#0F7C8C', '#1D4ED8', '#B45309', '#9D174D', '#047857', '#6D28D9', '#B91C1C', '#4B5B6B'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(OfflineCourseGroup::class, 'offline_course_group_id');
    }

    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'cohort_team_members', 'cohort_team_id', 'user_id')->withTimestamps();
    }
}
