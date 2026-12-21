<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExcelController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/kafedra/{department}', [DepartmentController::class, 'show'])->name('departments.show');
Route::get('/kafedra/{department}/chop', [DepartmentController::class, 'print'])->name('departments.print');
Route::get('/statistika', [StatsController::class, 'index'])->name('stats');
Route::get('/til/{locale}', [LocaleController::class, 'set'])->name('locale');

Route::get('/kirish', [AuthController::class, 'showLogin'])->name('login');
Route::post('/kirish', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/chiqish', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/profil', [AuthController::class, 'profile'])->name('profile');
    Route::put('/profil', [AuthController::class, 'updateProfile'])->name('profile.update');

    Route::post('/kafedra/{department}/xodim', [EmployeeController::class, 'store'])->name('employees.store');
    Route::put('/xodim/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/xodim/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
    Route::post('/kafedra/{department}/rasm', [DepartmentController::class, 'image'])->name('departments.image');

    Route::get('/eksport', [ExcelController::class, 'exportAll'])->name('export.all');
    Route::get('/eksport/statistika', [ExcelController::class, 'exportStats'])->name('export.stats');
    Route::get('/kafedra/{department}/eksport', [ExcelController::class, 'exportDepartment'])->name('export.department');
    Route::get('/kafedra/{department}/shablon', [ExcelController::class, 'template'])->name('import.template');
    Route::post('/kafedra/{department}/import', [ExcelController::class, 'import'])->name('import');

    Route::middleware('role:admin')->group(function () {
        Route::put('/kafedra/{department}/kvota', [DepartmentController::class, 'quota'])->name('departments.quota');
        Route::get('/foydalanuvchilar', [UserController::class, 'index'])->name('users.index');
        Route::post('/foydalanuvchilar', [UserController::class, 'store'])->name('users.store');
        Route::put('/foydalanuvchilar/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/foydalanuvchilar/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
