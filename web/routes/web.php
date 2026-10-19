<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ForgotPasswordController;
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
Route::middleware('guest:web,admin')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Ganti / Reset Password Langsung
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'resetPassword'])->name('password.update');
});

// Protected Routes (Auth for both web and admin)
Route::middleware('auth:web,admin')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    // Questionnaire
    Route::get('/kuisioner', [QuestionnaireController::class, 'index'])->name('questionnaire.index');
    Route::post('/kuisioner', [QuestionnaireController::class, 'store'])->name('questionnaire.store');

    // Requires questionnaire to be filled (for students)
    Route::middleware('has_filled_questionnaire')->group(function () {
        Route::get('/rekomendasi', [RecommendationController::class, 'index'])->name('recommendation.index');
        Route::get('/beasiswa/{id}', [ScholarshipController::class, 'show'])->name('scholarship.show');
    });
});

// Admin Panel Protected Routes
Route::middleware('auth:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::resource('scholarships', AdminScholarshipController::class)->names('scholarships');
    Route::post('scholarships/{id}/retrain', [AdminScholarshipController::class, 'retrainManual'])->name('scholarships.retrain');
    
    // Fitur Crawling Beasiswa (Manual & Pilihan Domain/Instansi Kampus)
    Route::get('crawler', [AdminCrawlerController::class, 'index'])->name('crawler.index');
    Route::post('crawler', [AdminCrawlerController::class, 'crawl'])->name('crawler.crawl');

    Route::resource('users', AdminUserController::class)->except(['update'])->names('users');
    Route::put('users/student/{id}', [AdminUserController::class, 'updateUser'])->name('users.update-student');
    Route::put('users/admin/{id}', [AdminUserController::class, 'updateAdmin'])->name('users.update-admin');
});

