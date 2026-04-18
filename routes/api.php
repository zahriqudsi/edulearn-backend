<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AdminCourseController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\CourseReviewController;
use App\Http\Controllers\Api\ManagerController;
use App\Http\Controllers\Api\ManagerCourseController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\AnnouncementController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public Auth Routes
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// Email Verification
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

// Authenticated Routes
Route::middleware('auth:sanctum')->group(function () {
    
    // User Session
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/email/resend', [AuthController::class, 'resendVerification']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // 🛡️ Super Admin Routes
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'getStats']);
        Route::get('/analytics', [AdminController::class, 'getAnalytics']);
        Route::get('/settings', [AdminController::class, 'getSettings']);
        Route::post('/settings', [AdminController::class, 'updateSettings']);

        // User Management
        Route::get('/users', [AdminController::class, 'getUsers']);
        Route::post('/users', [AdminController::class, 'storeUser']);
        Route::post('/users/{id}/update', [AdminController::class, 'updateUser']);
        Route::post('/users/{id}/delete', [AdminController::class, 'destroyUser']);
        Route::post('/users/{id}/status', [AdminController::class, 'updateUserStatus']);

        // Institution Management
        Route::get('/institutions', [AdminController::class, 'getInstitutions']);
        Route::post('/institutions', [AdminController::class, 'storeInstitution']);
        Route::post('/institutions/{id}/update', [AdminController::class, 'updateInstitution']);
        Route::post('/institutions/{id}/delete', [AdminController::class, 'destroyInstitution']);
        Route::post('/institutions/{id}/status', [AdminController::class, 'updateInstitutionStatus']);

        // Subscription Plans
        Route::get('/subscriptions', [AdminController::class, 'getSubscriptionPlans']);
        Route::post('/subscriptions', [AdminController::class, 'storeSubscriptionPlan']);
        Route::post('/subscriptions/{id}/update', [AdminController::class, 'updateSubscriptionPlan']);
        Route::post('/subscriptions/{id}/delete', [AdminController::class, 'destroySubscriptionPlan']);

        // Global Course & Curriculum Management
        Route::prefix('courses')->group(function () {
            Route::get('/', [AdminCourseController::class, 'index']);
            Route::post('/', [AdminCourseController::class, 'store']);
            Route::get('/{id}', [AdminCourseController::class, 'show']);
            Route::post('/{id}/update', [AdminCourseController::class, 'update']);
            Route::post('/{id}/delete', [AdminCourseController::class, 'destroy']);
            
            Route::post('/{id}/subjects', [AdminCourseController::class, 'storeSubject']);
        });

        Route::prefix('subjects')->group(function () {
            Route::post('/{id}/update', [AdminCourseController::class, 'updateSubject']);
            Route::post('/{id}/delete', [AdminCourseController::class, 'destroySubject']);
            Route::post('/{id}/modules', [AdminCourseController::class, 'storeModule']);
        });

        Route::prefix('modules')->group(function () {
            Route::post('/{id}/update', [AdminCourseController::class, 'updateModule']);
            Route::post('/{id}/delete', [AdminCourseController::class, 'destroyModule']);
            Route::post('/{id}/lessons', [AdminCourseController::class, 'storeLesson']);
        });

        Route::prefix('lessons')->group(function () {
            Route::post('/{id}/update', [AdminCourseController::class, 'updateLesson']);
            Route::post('/{id}/delete', [AdminCourseController::class, 'destroyLesson']);
        });
    });

    // 🏛️ Institution Admin (Manager) Routes
    Route::middleware('manager')->prefix('manager')->group(function () {
        Route::get('/stats', [ManagerController::class, 'getStats']);
        Route::get('/institution', [ManagerController::class, 'getInstitution']);
        Route::post('/institution/update', [ManagerController::class, 'updateInstitution']);

        Route::get('/users', [ManagerController::class, 'getUsers']);
        Route::post('/users', [ManagerController::class, 'storeUser']);
        Route::post('/users/{id}/update', [ManagerController::class, 'updateUser']);
        Route::post('/users/{id}/delete', [ManagerController::class, 'destroyUser']);

        Route::get('/courses', [ManagerController::class, 'getCourses']);
        Route::post('/courses', [ManagerController::class, 'storeCourse']);
        Route::get('/courses/{id}', [ManagerCourseController::class, 'show']);
        Route::post('/courses/{id}/update', [ManagerController::class, 'updateCourse']);
        Route::post('/courses/{id}/delete', [ManagerController::class, 'destroyCourse']);

        Route::post('/courses/{courseId}/subjects', [ManagerCourseController::class, 'storeSubject']);
        Route::post('/subjects/{id}/update', [ManagerCourseController::class, 'updateSubject']);
        Route::post('/subjects/{id}/delete', [ManagerCourseController::class, 'destroySubject']);
        Route::post('/subjects/{subjectId}/modules', [ManagerCourseController::class, 'storeModule']);
        
        Route::post('/modules/{id}/update', [ManagerCourseController::class, 'updateModule']);
        Route::post('/modules/{id}/delete', [ManagerCourseController::class, 'destroyModule']);
        Route::post('/modules/{moduleId}/lessons', [ManagerCourseController::class, 'storeLesson']);
        
        Route::post('/lessons/{id}/update', [ManagerCourseController::class, 'updateLesson']);
        Route::post('/lessons/{id}/delete', [ManagerCourseController::class, 'destroyLesson']);

        Route::get('/enrollments', [ManagerController::class, 'getEnrollments']);
        Route::post('/enrollments', [ManagerController::class, 'storeEnrollment']);
        Route::post('/enrollments/{id}/delete', [ManagerController::class, 'destroyEnrollment']);
        
        Route::get('/schedules', [ManagerController::class, 'getSchedules']);
        Route::post('/schedules', [ManagerController::class, 'storeSchedule']);
        Route::post('/schedules/{id}/delete', [ManagerController::class, 'destroySchedule']);
    });

    // 👨‍🏫 Teacher Routes
    Route::prefix('teacher')->group(function () {
        Route::get('/dashboard', [TeacherController::class, 'dashboard']);
        Route::get('/history', [TeacherController::class, 'getClassHistory']);
        Route::get('/enrollments', [TeacherController::class, 'getEnrolledStudents']);
        Route::get('/courses', [TeacherController::class, 'getCourses']);
        Route::post('/courses', [TeacherController::class, 'createCourse']);
        Route::post('/courses/{id}/update', [TeacherController::class, 'updateCourse']);
        Route::post('/courses/{id}/delete', [TeacherController::class, 'deleteCourse']);
        Route::post('/courses/{id}/subjects', [TeacherController::class, 'createSubject']);
        Route::post('/subjects/{id}/modules', [TeacherController::class, 'createModule']);
        Route::post('/modules/{id}/lessons', [TeacherController::class, 'createLesson']);
        Route::post('/courses/{id}/classes', [TeacherController::class, 'createClass']);
        Route::post('/courses/{id}/materials', [TeacherController::class, 'createMaterial']);
    });

    // 🎓 Student Routes
    Route::prefix('student')->group(function () {
        Route::get('/dashboard', [StudentController::class, 'dashboard']);
        Route::post('/enroll', [StudentController::class, 'enroll']);
        Route::post('/link-institution', [StudentController::class, 'linkInstitution']);
    });

    // General Course & Content Routes
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/categories', [CourseController::class, 'getCategories']);
    Route::get('/levels', [CourseController::class, 'getLevels']);
    Route::get('/courses/{id}', [CourseController::class, 'show']);
    Route::post('/lessons/{id}/complete', [CourseController::class, 'toggleLessonCompletion']);
    Route::get('/courses/{id}/reviews', [CourseReviewController::class, 'index']);
    Route::post('/courses/{id}/reviews', [CourseReviewController::class, 'store']);

    // Profile & Notifications
    Route::match(['patch', 'post'], '/profile', [ProfileController::class, 'update']);
    Route::match(['patch', 'post'], '/profile/password', [ProfileController::class, 'updatePassword']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::match(['patch', 'post'], '/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // Announcements
    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::middleware('manager')->post('/announcements', [AnnouncementController::class, 'store']);
});