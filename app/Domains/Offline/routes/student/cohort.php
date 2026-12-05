<?php

use App\Domains\Offline\Http\Controllers\Student\StudentCohortController;
use Illuminate\Support\Facades\Route;

/**
 * «التزامي وفريقي»: صفحة الطالب في جروب الدفعة (فريقه، مهامه، حضوره، نقاطه، إنذاراته).
 * يُحمَّل من routes/web/student.php داخل مجموعة role:student.
 */
Route::prefix('my-cohort')->name('student.cohort.')->group(function () {
    Route::get('/', [StudentCohortController::class, 'index'])->name('index');
    Route::get('/{group}', [StudentCohortController::class, 'show'])->name('show');
    Route::get('/{group}/tasks/{task}', [StudentCohortController::class, 'task'])->name('tasks.show');
    Route::post('/{group}/tasks/{task}/submit', [StudentCohortController::class, 'submit'])->name('tasks.submit');
});
