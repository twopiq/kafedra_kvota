<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExcelController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\QuotaRequestController;
use App\Http\Controllers\SnapshotController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/til/{locale}', [LocaleController::class, 'set'])->name('locale');

Route::get('/kirish', [AuthController::class, 'showLogin'])->name('login');
Route::post('/kirish', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/chiqish', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/kafedra/{department}', [DepartmentController::class, 'show'])->name('departments.show');
    Route::get('/kafedra/{department}/chop', [DepartmentController::class, 'print'])->name('departments.print');
    Route::get('/kafedra/{department}/rasm', [DepartmentController::class, 'cover'])->name('departments.cover');
    Route::get('/statistika', [StatsController::class, 'index'])->name('stats');
    Route::get('/profil', [AuthController::class, 'profile'])->name('profile');
    Route::put('/profil', [AuthController::class, 'updateProfile'])->name('profile.update');

    Route::post('/kafedra/{department}/xodim', [EmployeeController::class, 'store'])->name('employees.store');
    Route::put('/xodim/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/xodim/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
    Route::post('/xodim/{id}/tiklash', [EmployeeController::class, 'restore'])->name('employees.restore');
    Route::post('/kafedra/{department}/kvota-sorov', [QuotaRequestController::class, 'store'])->name('requests.store');
    Route::post('/kafedra/{department}/rasm', [DepartmentController::class, 'image'])->name('departments.image');

    Route::get('/eksport', [ExcelController::class, 'exportAll'])->name('export.all');
    Route::get('/eksport/statistika', [ExcelController::class, 'exportStats'])->name('export.stats');
    Route::get('/kafedra/{department}/eksport', [ExcelController::class, 'exportDepartment'])->name('export.department');
    Route::get('/kafedra/{department}/shablon', [ExcelController::class, 'template'])->name('import.template');
    Route::post('/kafedra/{department}/import', [ExcelController::class, 'import'])->name('import');
    Route::get('/kafedra/{department}/import/korish', [ExcelController::class, 'preview'])->name('import.preview');
    Route::post('/kafedra/{department}/import/tasdiq', [ExcelController::class, 'confirm'])->name('import.confirm');
    Route::post('/kafedra/{department}/import/bekor', [ExcelController::class, 'cancel'])->name('import.cancel');
    Route::get('/tarix', [SnapshotController::class, 'index'])->name('history')->middleware('role:admin,moderator');
    Route::get('/sorovlar', [QuotaRequestController::class, 'index'])->name('requests')->middleware('role:admin,moderator');

    Route::middleware('role:admin')->group(function () {
        Route::get('/jurnal', [AuditController::class, 'index'])->name('audit');
        Route::get('/eksport/zaxira', [ExcelController::class, 'backup'])->name('export.backup');
        Route::post('/tarix', [SnapshotController::class, 'store'])->name('history.store');
        Route::delete('/tarix/{snapshot}', [SnapshotController::class, 'destroy'])->name('history.destroy');
        Route::get('/boshqaruv', [AdminController::class, 'dashboard'])->name('admin');
        Route::get('/server', [AdminController::class, 'server'])->name('server');
        Route::get('/zaxira', [BackupController::class, 'index'])->name('backups');
        Route::post('/zaxira', [BackupController::class, 'store'])->name('backups.store');
        Route::get('/zaxira/{backup}/yuklash', [BackupController::class, 'download'])->name('backups.download');
        Route::post('/zaxira/{backup}/tiklash', [BackupController::class, 'restore'])->name('backups.restore');
        Route::put('/zaxira/sozlama', [BackupController::class, 'settings'])->name('backups.settings');
        Route::get('/sozlamalar', [SettingsController::class, 'index'])->name('settings');
        Route::put('/sozlamalar', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/sozlamalar/namuna-ochirish', [SettingsController::class, 'clearDemo'])->name('settings.clear-demo');
        Route::post('/sorovlar/{quotaRequest}', [QuotaRequestController::class, 'decide'])->name('requests.decide');
        Route::post('/kafedralar', [DepartmentController::class, 'store'])->name('departments.store');
        Route::delete('/kafedra/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
        Route::put('/kafedra/{department}/kvota', [DepartmentController::class, 'quota'])->name('departments.quota');
        Route::get('/foydalanuvchilar', [UserController::class, 'index'])->name('users.index');
        Route::post('/foydalanuvchilar', [UserController::class, 'store'])->name('users.store');
        Route::put('/foydalanuvchilar/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/foydalanuvchilar/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
