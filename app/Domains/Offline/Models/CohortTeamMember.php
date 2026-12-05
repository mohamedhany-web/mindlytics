<?php

namespace App\Domains\Offline\Models;

use Illuminate\Database\Eloquent\Model;

class CohortTeamMember extends Model
{
    protected $fillable = ['cohort_team_id', 'offline_course_group_id', 'user_id'];
}
