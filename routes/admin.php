<?php

use App\Http\Middleware\CheckBlockedUser;
use App\Http\Middleware\RoleMiddleware;
use App\Livewire\Admin\AnnouncementIndex;
use App\Livewire\Admin\ClassroomIndex;
use App\Livewire\Admin\CoursePriceIndex;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\StudentIndex;
use App\Livewire\Admin\SubjectIndex;
use App\Livewire\Admin\TeacherIndex;
use App\Http\Controllers\ImpersonateController;
use Illuminate\Support\Facades\Route;

use App\Livewire\Admin\CarouselIndex;
use App\Livewire\Admin\StatIndex;
use App\Livewire\Admin\ReviewIndex;
use App\Livewire\Admin\CertificateIndex;

Route::middleware(['auth', CheckBlockedUser::class, RoleMiddleware::class . ':admin'])
  ->prefix('admin')
  ->name('admin.')
  ->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/carousels', CarouselIndex::class)->name('carousels.index');
    Route::get('/stats', StatIndex::class)->name('stats.index');
    Route::get('/reviews', ReviewIndex::class)->name('reviews.index');
    Route::get('/certificates', CertificateIndex::class)->name('certificates.index');
    Route::get('/course-prices', CoursePriceIndex::class)->name('course-prices');
    Route::get('/teachers', TeacherIndex::class)->name('teachers.index');
    Route::get('/students', StudentIndex::class)->name('students.index');
    Route::get('/classrooms', ClassroomIndex::class)->name('classrooms.index');
    Route::get('/subjects', SubjectIndex::class)->name('subjects.index');
    Route::get('/announcements', AnnouncementIndex::class)->name('announcements.index');

    Route::get('/impersonate/{userId}', [ImpersonateController::class, 'start'])->name('impersonate.start');
    Route::get('/stop-impersonate', [ImpersonateController::class, 'stop'])->name('impersonate.stop');
  });
