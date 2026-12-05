<?php

use App\Domains\Offline\Http\Controllers\Instructor\CohortController;
use Illuminate\Support\Facades\Route;

/**
 * «الدفعات»: إدارة طلاب الجروب المختلط من جهة المدرّب.
 * يُحمَّل من داخل مجموعة instructor في routes/web/instructor.php.
 */
Route::prefix('cohorts')->name('cohorts.')->group(function () {
    Route::get('/', [CohortController::class, 'index'])->name('index');
    Route::get('/{group}', [CohortController::class, 'show'])->name('show');
    Route::get('/{group}/export', [CohortController::class, 'export'])->name('export');
    Route::get('/{group}/sessions/{session}/attendance', [CohortController::class, 'attendance'])->name('attendance');
    Route::post('/{group}/sessions/{session}/attendance', [CohortController::class, 'saveAttendance'])->name('attendance.save');
    Route::post('/{group}/teams', [CohortController::class, 'storeTeam'])->name('teams.store');
    Route::post('/{group}/teams/auto', [CohortController::class, 'autoTeams'])->name('teams.auto');
    Route::post('/{group}/teams/assign', [CohortController::class, 'assignTeams'])->name('teams.assign');
    Route::put('/{group}/teams/{team}', [CohortController::class, 'updateTeam'])->name('teams.update');
    Route::delete('/{group}/teams/{team}', [CohortController::class, 'destroyTeam'])->name('teams.destroy');
    Route::get('/{group}/tasks/create', [CohortController::class, 'createTask'])->name('tasks.create');
    Route::post('/{group}/tasks', [CohortController::class, 'storeTask'])->name('tasks.store');
    Route::get('/{group}/tasks/{task}', [CohortController::class, 'showTask'])->name('tasks.show');
    Route::post('/{group}/tasks/{task}/grade/{submission}', [CohortController::class, 'gradeTask'])->name('tasks.grade');
    Route::get('/{group}/students/{student}', [CohortController::class, 'student'])->name('students.show');
    Route::post('/{group}/students/{student}/adjust', [CohortController::class, 'adjust'])->name('students.adjust');
    Route::post('/{group}/warnings/{warning}/resolve', [CohortController::class, 'resolveWarning'])->name('warnings.resolve');
});
