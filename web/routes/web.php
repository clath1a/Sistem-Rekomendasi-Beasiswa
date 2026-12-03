<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\QuestionnaireController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\ScholarshipController;

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminScholarshipController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminCrawlerController;

// Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');

// Auth Routes (Guest only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Ganti / Reset Password Langsung
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'resetPassword'])->name('password.update');
});

// Protected Routes (Auth for both admin and siswa)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    // Questionnaire
    Route::get('/kuisioner', [QuestionnaireController::class, 'index'])->name('questionnaire.index');
    Route::post('/kuisioner', [QuestionnaireController::class, 'store'])->name('questionnaire.store');

    // Panduan Penggunaan Aplikasi
    Route::get('/panduan', [GuideController::class, 'index'])->name('guide.index');

    // Requires questionnaire to be filled (for students)
    Route::middleware('has_filled_questionnaire')->group(function () {
        Route::get('/rekomendasi', [RecommendationController::class, 'index'])->name('recommendation.index');
        Route::post('/rekomendasi/ulang', [RecommendationController::class, 'refresh'])->name('recommendation.refresh');
        Route::get('/beasiswa/{id}', [ScholarshipController::class, 'show'])->name('scholarship.show');
    });
});

// Admin Panel Protected Routes
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('scholarships/retrain-status', [AdminScholarshipController::class, 'retrainStatus'])->name('scholarships.retrain-status');
    Route::post('scholarships/retrain-status/dismiss', [AdminScholarshipController::class, 'dismissRetrainStatus'])->name('scholarships.retrain-dismiss');
    Route::resource('scholarships', AdminScholarshipController::class)->names('scholarships');
    Route::post('scholarships/retrain-all', [AdminScholarshipController::class, 'retrainAll'])->name('scholarships.retrain-all');
    
    // Fitur Crawling Beasiswa (Manual & Pilihan Domain/Instansi Kampus)
    Route::get('crawler', [AdminCrawlerController::class, 'index'])->name('crawler.index');
    Route::post('crawler', [AdminCrawlerController::class, 'crawl'])->name('crawler.crawl');
    Route::post('crawler/test-domain', [AdminCrawlerController::class, 'testDomain'])->name('crawler.test-domain');
    Route::post('crawler/store-domain', [AdminCrawlerController::class, 'storeDomain'])->name('crawler.store-domain');
    Route::delete('crawler/delete-domain/{domain}', [AdminCrawlerController::class, 'deleteDomain'])->name('crawler.delete-domain');

    Route::resource('users', AdminUserController::class)->except(['update'])->names('users');
    Route::put('users/student/{id}', [AdminUserController::class, 'updateUser'])->name('users.update-student');
    Route::put('users/admin/{id}', [AdminUserController::class, 'updateAdmin'])->name('users.update-admin');
});

// Panduan Belajar Source Code (dapat dibuka langsung di browser via /docs/panduan-belajar/)
Route::get('/docs/panduan-belajar', [DocsController::class, 'index'])->name('docs.index');
Route::get('/docs/panduan-belajar/{path}', [DocsController::class, 'show'])
    ->where('path', '.*')
    ->name('docs.show');

