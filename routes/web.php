<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChurchServiceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DioceseController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FinancialTransactionController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HierarchyOptionsController;
use App\Http\Controllers\JimboController;
use App\Http\Controllers\LeaderController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TawiController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['sw', 'en'], true), 404);
    session(['locale' => $locale]);

    return back()->withCookie(cookie('kmt_locale', $locale, 60 * 24 * 365));
})->name('locale.switch');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.reset.update');

    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
    Route::get('/register/google', [GoogleAuthController::class, 'showComplete'])->name('auth.google.complete');
    Route::post('/register/google', [GoogleAuthController::class, 'complete'])->middleware('throttle:15,1')->name('auth.google.complete.submit');

    Route::prefix('register/options')->name('register.options.')->group(function () {
        Route::get('/dioceses', [GoogleAuthController::class, 'dioceses'])->name('dioceses');
        Route::get('/dioceses/{diocese}/majimbo', [GoogleAuthController::class, 'majimbo'])->name('majimbo');
        Route::get('/majimbo/{jimbo}/tawis', [GoogleAuthController::class, 'tawis'])->name('tawis');
    });
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/password/setup', [PasswordController::class, 'showSetup'])->name('password.setup');
    Route::post('/password/setup', [PasswordController::class, 'storeSetup'])->name('password.setup.store');
    Route::get('/password/change', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password/change', [PasswordController::class, 'update'])->name('password.update');

    Route::get('/', [DashboardController::class, 'home'])->name('dashboard');
    Route::get('/organization', [DashboardController::class, 'organization'])->name('organization.dashboard');

    // ---------------------------------------------------------------- Dayosisi
    Route::get('/dioceses', [DioceseController::class, 'index'])->name('dioceses.index');
    Route::get('/dioceses/create', [DioceseController::class, 'create'])->name('dioceses.create');
    Route::post('/dioceses', [DioceseController::class, 'store'])->name('dioceses.store');
    Route::get('/dioceses/{diocese}', [DioceseController::class, 'show'])->name('dioceses.show');
    Route::get('/dioceses/{diocese}/edit', [DioceseController::class, 'edit'])->name('dioceses.edit');
    Route::put('/dioceses/{diocese}', [DioceseController::class, 'update'])->name('dioceses.update');
    Route::patch('/dioceses/{diocese}/status', [DioceseController::class, 'toggleStatus'])->name('dioceses.status');

    // Jimbo registration happens inside its parent Diocese
    Route::get('/dioceses/{diocese}/majimbo/create', [JimboController::class, 'create'])->name('dioceses.majimbo.create');
    Route::post('/dioceses/{diocese}/majimbo', [JimboController::class, 'store'])->name('dioceses.majimbo.store');

    // ---------------------------------------------------------------- Majimbo
    Route::get('/majimbo', [JimboController::class, 'index'])->name('majimbo.index');
    Route::get('/majimbo/{jimbo}', [JimboController::class, 'show'])->name('majimbo.show');
    Route::get('/majimbo/{jimbo}/edit', [JimboController::class, 'edit'])->name('majimbo.edit');
    Route::put('/majimbo/{jimbo}', [JimboController::class, 'update'])->name('majimbo.update');
    Route::patch('/majimbo/{jimbo}/status', [JimboController::class, 'toggleStatus'])->name('majimbo.status');

    // Tawi registration happens inside its parent Jimbo
    Route::get('/majimbo/{jimbo}/tawis/create', [TawiController::class, 'create'])->name('majimbo.tawis.create');
    Route::post('/majimbo/{jimbo}/tawis', [TawiController::class, 'store'])->name('majimbo.tawis.store');

    // ---------------------------------------------------------------- Matawi
    Route::get('/tawis', [TawiController::class, 'index'])->name('tawis.index');
    Route::get('/tawis/{tawi}', [TawiController::class, 'show'])->name('tawis.show');
    Route::get('/tawis/{tawi}/edit', [TawiController::class, 'edit'])->name('tawis.edit');
    Route::put('/tawis/{tawi}', [TawiController::class, 'update'])->name('tawis.update');
    Route::patch('/tawis/{tawi}/status', [TawiController::class, 'toggleStatus'])->name('tawis.status');

    // ---------------------------------------------------------------- Registration documents
    Route::post('/documents/{unitType}/{unitId}', [DocumentController::class, 'store'])
        ->whereIn('unitType', ['diocese', 'jimbo', 'tawi'])->whereNumber('unitId')->name('documents.store');
    Route::get('/documents/{document}/view', [DocumentController::class, 'view'])->name('documents.view');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    // ---------------------------------------------------------------- Transfers
    Route::get('/transfers', [TransferController::class, 'index'])->name('transfers.index');
    Route::get('/transfers/create', [TransferController::class, 'create'])->name('transfers.create');
    Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
    Route::get('/transfers/{transfer}', [TransferController::class, 'show'])->name('transfers.show');
    Route::post('/transfers/{transfer}/approve', [TransferController::class, 'approve'])->name('transfers.approve');
    Route::post('/transfers/{transfer}/reject', [TransferController::class, 'reject'])->name('transfers.reject');
    Route::post('/transfers/{transfer}/cancel', [TransferController::class, 'cancel'])->name('transfers.cancel');

    // ---------------------------------------------------------------- Hierarchy options (JSON, cascading selects)
    Route::prefix('org/options')->name('org.options.')->group(function () {
        Route::get('/dioceses', [HierarchyOptionsController::class, 'dioceses'])->name('dioceses');
        Route::get('/dioceses/{diocese}/majimbo', [HierarchyOptionsController::class, 'majimbo'])->name('majimbo');
        Route::get('/majimbo/{jimbo}/tawis', [HierarchyOptionsController::class, 'tawis'])->name('tawis');
    });

    // ---------------------------------------------------------------- Organizational Leaders
    Route::get('/leaders', [LeaderController::class, 'index'])->name('leaders.index');
    Route::get('/leaders/create', [LeaderController::class, 'create'])->name('leaders.create');
    Route::post('/leaders', [LeaderController::class, 'store'])->name('leaders.store');
    Route::get('/leaders/{leader}', [LeaderController::class, 'show'])->name('leaders.show');
    Route::get('/leaders/{leader}/edit', [LeaderController::class, 'edit'])->name('leaders.edit');
    Route::put('/leaders/{leader}', [LeaderController::class, 'update'])->name('leaders.update');
    Route::patch('/leaders/{leader}/status', [LeaderController::class, 'toggleStatus'])->name('leaders.status');
    Route::delete('/leaders/{leader}', [LeaderController::class, 'destroy'])->name('leaders.destroy');

    // ---------------------------------------------------------------- Organizational Departments
    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::get('/departments/create', [DepartmentController::class, 'create'])->name('departments.create');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    Route::get('/departments/{department}', [DepartmentController::class, 'show'])->name('departments.show');
    Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
    Route::patch('/departments/{department}/status', [DepartmentController::class, 'toggleStatus'])->name('departments.status');
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
    Route::post('/departments/{department}/leaders', [DepartmentController::class, 'storeLeader'])->name('departments.leaders.store');
    Route::patch('/departments/{department}/leaders/{leader}/status', [DepartmentController::class, 'toggleLeaderStatus'])->name('departments.leaders.status');
    Route::delete('/departments/{department}/leaders/{leader}', [DepartmentController::class, 'destroyLeader'])->name('departments.leaders.destroy');

    // ---------------------------------------------------------------- Organizational Projects, Activities & Revenues
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::post('/projects/{project}/activities', [ProjectController::class, 'storeActivity'])->name('projects.activities.store');
    Route::post('/projects/{project}/revenues', [ProjectController::class, 'storeRevenue'])->name('projects.revenues.store');

    // ---------------------------------------------------------------- Users & assignments
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/pending', [UserController::class, 'pending'])->name('users.pending');
    Route::post('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
    Route::post('/users/{user}/reject', [UserController::class, 'reject'])->name('users.reject');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
    Route::post('/users/{user}/send-password-reset', [UserController::class, 'sendPasswordReset'])->name('users.send-password-reset');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // ---------------------------------------------------------------- Membership & finance (hierarchy consumers)
    Route::get('/members', [MemberController::class, 'index'])->name('members.index');
    Route::get('/members/create', [MemberController::class, 'create'])->name('members.create');
    Route::post('/members', [MemberController::class, 'store'])->name('members.store');

    Route::get('/finance', [FinancialTransactionController::class, 'index'])->name('finance.index');
    Route::get('/finance/create', [FinancialTransactionController::class, 'create'])->name('finance.create');
    Route::post('/finance', [FinancialTransactionController::class, 'store'])->name('finance.store');

    // ---------------------------------------------------------------- Ibada / Church Services
    Route::get('/services', [ChurchServiceController::class, 'index'])->name('services.index');
    Route::get('/services/create', [ChurchServiceController::class, 'create'])->name('services.create');
    Route::post('/services', [ChurchServiceController::class, 'store'])->name('services.store');
    Route::get('/services/{service}', [ChurchServiceController::class, 'show'])->name('services.show');
    Route::get('/services/{service}/edit', [ChurchServiceController::class, 'edit'])->name('services.edit');
    Route::put('/services/{service}', [ChurchServiceController::class, 'update'])->name('services.update');
    Route::delete('/services/{service}', [ChurchServiceController::class, 'destroy'])->name('services.destroy');
    Route::get('/services/{service}/photos/{photo}', [ChurchServiceController::class, 'viewPhoto'])->name('services.photos.view');
    Route::get('/services/{service}/photos/{photo}/download', [ChurchServiceController::class, 'downloadPhoto'])->name('services.photos.download');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});
