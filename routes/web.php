<?php

use App\Http\Controllers\GuardianLinkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\SpecializationController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return match (auth()->user()->role) {
        'admin'   => app(DashboardController::class)->adminDashboard(),
        'teacher' => app(DashboardController::class)->teacherDashboard(),
        'student' => app(DashboardController::class)->studentDashboard(),
        'parent'  => app(DashboardController::class)->parentDashboard(),
        default   => abort(403, "You are not allowed to go to this page"),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::resource('subjects', SubjectController::class);
    Route::resource('teachers', TeacherController::class);

    // السوبر أدمن بس: إضافة / تعديل / حذف (لازم قبل الشو عشان /admins/create ما يتفهمش كـ id)
    Route::middleware('super')->group(function () {
        Route::resource('admins', AdminController::class)->except(['index', 'show']);
    });
    // أي أدمن: عرض بس
    Route::resource('admins', AdminController::class)->only(['index', 'show']);

    // بحث وربط الطلاب بأولياء الأمور
    // (لازم قبل الـ resource عشان /search ما يتفهمش كـ id)
    Route::get('students/search', [GuardianLinkController::class, 'searchStudents'])->name('students.search');
    Route::get('parents/search', [GuardianLinkController::class, 'searchGuardians'])->name('parents.search');
    Route::get('students/suggest', [GuardianLinkController::class, 'suggestStudents'])->name('students.suggest');
    Route::get('parents/suggest', [GuardianLinkController::class, 'suggestGuardians'])->name('parents.suggest');

    Route::post('students/{student}/guardians', [GuardianLinkController::class, 'linkGuardians'])->name('students.guardians.store');
    Route::patch('students/{student}/guardians/{guardian}/primary', [GuardianLinkController::class, 'setPrimary'])->name('students.guardians.primary');
    Route::delete('students/{student}/guardians/{guardian}', [GuardianLinkController::class, 'unlink'])->name('students.guardians.destroy');

    Route::post('parents/{guardian}/students', [GuardianLinkController::class, 'linkStudents'])->name('parents.students.store');

    Route::resource('parents', ParentController::class);
    Route::resource('students', StudentController::class);

    Route::resource('departments', DepartmentController::class);

    Route::get('departments/{department}/specializations/create', [SpecializationController::class, 'create'])
        ->name('departments.specializations.create');

    // تخصصات القسم: إضافة / تعديل / حذف (من صفحة show القسم)
    Route::post('departments/{department}/specializations', [SpecializationController::class, 'store'])
        ->name('departments.specializations.store');
    Route::put('specializations/{specialization}', [SpecializationController::class, 'update'])
        ->name('specializations.update');
    Route::delete('specializations/{specialization}', [SpecializationController::class, 'destroy'])
        ->name('specializations.destroy');
});

require __DIR__.'/auth.php';
