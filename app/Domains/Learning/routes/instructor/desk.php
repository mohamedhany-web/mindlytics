<?php

use App\Domains\Learning\Http\Controllers\Instructor\CourseDescriptionController;
use App\Domains\Learning\Http\Controllers\Instructor\DeskContentController;
use App\Domains\Learning\Http\Controllers\Instructor\DeskGradingController;
use Illuminate\Support\Facades\Route;

/**
 * مكتب المدرّب: صفحات العرض الجديدة + حفظ توصيف الكورس (حقول التوصيف بس).
 * يُحمَّل من داخل مجموعة instructor في routes/web/instructor.php.
 */
Route::get('content', [DeskContentController::class, 'index'])->name('content.index');
Route::get('grading', [DeskGradingController::class, 'index'])->name('grading.index');
Route::put('courses/{course}/description', [CourseDescriptionController::class, 'update'])->name('courses.description.update');
