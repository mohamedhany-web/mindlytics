<?php

use App\Domains\Offline\Http\Controllers\Admin\AdminCohortController;
use Illuminate\Support\Facades\Route;

/** متابعة الإدارة لالتزام الدفعات: سيشنات من غير حضور، طلاب في خطر، وقرار الشهادة. */
Route::prefix('cohorts')->name('cohorts.')->group(function () {
    Route::get('/', [AdminCohortController::class, 'index'])->name('index');
    Route::get('/{group}/export', [AdminCohortController::class, 'export'])->name('export');
    Route::post('/warnings/{warning}/resolve', [AdminCohortController::class, 'resolve'])->name('warnings.resolve');
});
