<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AdmitCardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExamScheduleController;
use App\Http\Controllers\Api\ExamSubjectSettingController;
use App\Http\Controllers\Api\FeeDueController;
use App\Http\Controllers\Api\FeeStructureController;
use App\Http\Controllers\Api\GenericController;
use App\Http\Controllers\Api\GradingScaleController;
use App\Http\Controllers\Api\MarkManagementController;
use App\Http\Controllers\Api\PromotionController;
use App\Http\Controllers\Api\ResultController;
use App\Http\Controllers\Api\RoutineController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\StudentManagementController;
use App\Http\Controllers\Api\StudentPortalController;
use App\Http\Controllers\Api\TeacherManagementController;
use App\Http\Controllers\Api\TeacherPortalController;
use App\Http\Controllers\Api\TransactionCategoryController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WebsiteController;
use App\Http\Controllers\Api\YearRolloverController;
use App\Http\Middleware\EnsureLoginIsActive;
use App\Models\Notice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['ok' => true, 'app' => 'SchoolERP']));
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
Route::get('/notices-public', function () {
    return response()->json(Notice::currentlyVisible()->latest()->paginate(20));
});
Route::get('/website', [WebsiteController::class, 'home']);
Route::get('/website/gallery', [WebsiteController::class, 'gallery']);
Route::post('/admission-enquiry', [WebsiteController::class, 'storeEnquiry'])->middleware('throttle:5,1');
Route::middleware(['auth:sanctum', EnsureLoginIsActive::class])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/change-password', [AuthController::class, 'changePassword'])->middleware('throttle:5,1');
    Route::get('/activity-logs', [ActivityLogController::class, 'index']);
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('can:view-dashboard');
    Route::middleware('can:manage-users')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{id}', [UserController::class, 'show']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);
    });
    Route::middleware('can:manage-roles')->group(function () {
        Route::get('/roles', [UserController::class, 'roles']);
        Route::post('/roles', [UserController::class, 'storeRole']);
        Route::put('/roles/{id}', [UserController::class, 'updateRole']);
        Route::delete('/roles/{id}', [UserController::class, 'destroyRole']);
        Route::get('/permissions', [UserController::class, 'permissions']);
    });
    Route::middleware('can:manage-exams')->group(function () {
        Route::get('/exam-schedules/options', [ExamScheduleController::class, 'options']);
        Route::get('/exam-schedules', [ExamScheduleController::class, 'index']);
        Route::post('/exam-schedules', [ExamScheduleController::class, 'store']);
        Route::post('/exam-schedules/bulk', [ExamScheduleController::class, 'storeMany']);
        Route::put('/exam-schedules/{examSchedule}', [ExamScheduleController::class, 'update']);
        Route::delete('/exam-schedules/{examSchedule}', [ExamScheduleController::class, 'destroy']);
        Route::get('/admit-cards/options', [AdmitCardController::class, 'options']);
        Route::get('/admit-cards/students', [AdmitCardController::class, 'students']);
        Route::post('/marks/bulk', [MarkManagementController::class, 'storeMany']);
        Route::get('/marks/export', [MarkManagementController::class, 'export']);
        Route::post('/marks/import', [MarkManagementController::class, 'import']);
        Route::get('/results', [ResultController::class, 'index']);
        Route::get('/results/student/{studentId}/exam/{examId}', [ResultController::class, 'studentResult']);
    });
    Route::middleware('can:manage-academic')->group(function () {
        Route::get('/grading-scale', [GradingScaleController::class, 'index']);
        Route::put('/grading-scale', [GradingScaleController::class, 'update']);
        Route::get('/exam-subject-settings/exams', [ExamSubjectSettingController::class, 'examOptions']);
        Route::get('/exam-subject-settings', [ExamSubjectSettingController::class, 'index']);
        Route::post('/exam-subject-settings', [ExamSubjectSettingController::class, 'save']);
    });
    Route::middleware('can:manage-settings')->group(function () {
        Route::get('/settings', [SettingsController::class, 'show']);
        Route::post('/settings', [SettingsController::class, 'update']);
        Route::delete('/settings/logo', [SettingsController::class, 'removeLogo']);
    });
    Route::middleware('can:manage-notices')->group(function () {
        Route::get('/cms/setting', [WebsiteController::class, 'settings']);
        Route::put('/cms/setting', [WebsiteController::class, 'updateSetting']);
        Route::get('/cms/sliders', [WebsiteController::class, 'sliders']);
        Route::post('/cms/sliders', [WebsiteController::class, 'storeSlider']);
        Route::delete('/cms/sliders/{id}', [WebsiteController::class, 'deleteSlider']);
        Route::get('/cms/galleries', [WebsiteController::class, 'galleries']);
        Route::post('/cms/galleries', [WebsiteController::class, 'storeGallery']);
        Route::delete('/cms/galleries/{id}', [WebsiteController::class, 'deleteGallery']);
        Route::get('/cms/enquiries', [WebsiteController::class, 'enquiries']);
        Route::put('/cms/enquiries/{id}', [WebsiteController::class, 'updateEnquiry']);
    });
    Route::get('/fee-due', [FeeDueController::class, 'index'])->middleware('can:manage-fees');
    Route::middleware('can:manage-fees')->group(function () {
        Route::get('/fee-structures', [FeeStructureController::class, 'index']);
        Route::get('/fee-structures/quote', [FeeStructureController::class, 'quote']);
        Route::post('/fee-structures', [FeeStructureController::class, 'store']);
        Route::post('/fee-structures/monthly-overrides', [FeeStructureController::class, 'storeMonthlyOverride']);
        Route::delete('/fee-structures/{feeStructure}/monthly-overrides/{month}', [FeeStructureController::class, 'destroyMonthlyOverride']);
    });
    Route::middleware('can:manage-accounts')->group(function () {
        Route::get('/transaction-categories', [TransactionCategoryController::class, 'index']);
        Route::post('/transaction-categories', [TransactionCategoryController::class, 'store']);
        Route::put('/transaction-categories/{transactionCategory}', [TransactionCategoryController::class, 'update']);
        Route::delete('/transaction-categories/{transactionCategory}', [TransactionCategoryController::class, 'archive']);
        Route::post('/transaction-categories/{transactionCategory}/restore', [TransactionCategoryController::class, 'restore']);
    });
    Route::post('/academic-years/rollover', [YearRolloverController::class, 'store'])->middleware('can:manage-academic');
    Route::post('/promote', [PromotionController::class, 'promote'])->middleware('can:manage-students');
    Route::post('/portal/students/{studentId}/link-user', [StudentPortalController::class, 'linkUser'])->middleware('can:manage-students');
    Route::post('/portal/students/{studentId}/user', [StudentPortalController::class, 'createUser'])->middleware('can:manage-students');
    Route::middleware('can:manage-teachers')->group(function () {
        Route::get('/teachers', [TeacherManagementController::class, 'index']);
        Route::get('/teachers/export', [TeacherManagementController::class, 'export']);
        Route::post('/teachers/import', [TeacherManagementController::class, 'import']);
        Route::post('/teachers/trash', [TeacherManagementController::class, 'destroyMany']);
        Route::post('/teachers/restore', [TeacherManagementController::class, 'restore']);
        Route::post('/teachers/{id}/restore', [TeacherManagementController::class, 'restore']);
        Route::delete('/teachers/{id}', [TeacherManagementController::class, 'destroy']);
    });
    Route::middleware('can:manage-students')->group(function () {
        Route::get('/students/filter-options', [StudentManagementController::class, 'filterOptions']);
        Route::get('/students/export', [StudentManagementController::class, 'export']);
        Route::post('/students/import', [StudentManagementController::class, 'import']);
        Route::post('/students/trash', [StudentManagementController::class, 'destroyMany']);
        Route::post('/students/restore', [StudentManagementController::class, 'restoreMany']);
        Route::delete('/students/{id}', [StudentManagementController::class, 'destroy']);
        Route::post('/students/{id}/restore', [StudentManagementController::class, 'restore']);
    });
    Route::get('/teacher-portal/me', [TeacherPortalController::class, 'me']);
    Route::get('/portal/me', [StudentPortalController::class, 'me']);
    $res = ['academic-years', 'classes', 'sections', 'subjects', 'teachers', 'students', 'guardians', 'routines', 'attendances', 'teacher-attendances', 'exams', 'marks', 'fee-collections', 'transactions', 'notices'];
    $permissions = [
        'academic-years' => 'manage-academic', 'classes' => 'manage-academic', 'sections' => 'manage-academic', 'subjects' => 'manage-academic',
        'teachers' => 'manage-teachers', 'students' => 'manage-students', 'guardians' => 'manage-students',
        'routines' => 'manage-routine', 'attendances' => 'manage-attendance', 'teacher-attendances' => 'manage-attendance',
        'exams' => 'manage-exams', 'marks' => 'manage-exams', 'fee-structures' => 'manage-fees', 'fee-collections' => 'manage-fees',
        'transactions' => 'manage-accounts', 'notices' => 'manage-notices',
    ];
    Route::middleware('can:view-routines')->group(function () {
        Route::get('/routine-options', [RoutineController::class, 'options']);
        Route::get('/routines', [RoutineController::class, 'index']);
        Route::get('/routines/{id}', [RoutineController::class, 'show']);
    });
    foreach ($res as $r) {
        Route::middleware('can:'.$permissions[$r])->group(function () use ($r) {
            if (in_array($r, ['attendances', 'teacher-attendances', 'transactions'], true)) {
                Route::post("/$r/restore", fn (Request $request) => app(GenericController::class)->restore($request, $r));
            }
            if ($r !== 'teachers' && $r !== 'routines') {
                Route::get("/$r", fn (Request $req) => app(GenericController::class)->index($req, $r));
            }
            Route::post("/$r", fn (Request $req) => app(GenericController::class)->store($req, $r));
            if ($r !== 'routines') {
                Route::get("/$r/{id}", fn ($id) => app(GenericController::class)->show($r, $id));
            }
            Route::put("/$r/{id}", fn (Request $req, $id) => app(GenericController::class)->update($req, $r, $id));
            Route::post("/$r/{id}/update", fn (Request $req, $id) => app(GenericController::class)->update($req, $r, $id));
            Route::patch("/$r/{id}", fn (Request $req, $id) => app(GenericController::class)->update($req, $r, $id));
            if (! in_array($r, ['teachers', 'students'], true)) {
                Route::delete("/$r/{id}", fn ($id) => app(GenericController::class)->destroy($r, $id));
            }
        });
    }
});
