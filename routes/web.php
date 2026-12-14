
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CompanyRegistrationController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\CompanyController;

Route::get('/terminos-de-uso', function () {
    return view('legal.terms');
})->name('legal.terms');

Route::get('/aviso-de-privacidad', function () {
    return view('legal.privacy');
})->name('legal.privacy');

Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->role === 'superadmin'
            ? redirect()->route('superadmin.companies.index')
            : redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {

    Route::get('/registro-empresa', [
        CompanyRegistrationController::class,
        'create'
    ])->name('company.register');

    Route::post('/registro-empresa', [
        CompanyRegistrationController::class,
        'store'
    ])->name('company.register.store');

});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'role:owner'])
    ->name('dashboard');

Route::middleware(['auth', 'role:superadmin'])->prefix('superadmin')->group(function () {
    Route::get('/empresas', [CompanyController::class, 'index'])
        ->name('superadmin.companies.index');

    Route::post('/empresas', [CompanyController::class, 'store'])
        ->name('superadmin.companies.store');

    Route::get('/empresas/{company}/editar', [CompanyController::class, 'edit'])
        ->name('superadmin.companies.edit');

    Route::put('/empresas/{company}', [CompanyController::class, 'update'])
        ->name('superadmin.companies.update');

    Route::patch('/empresas/{company}/estado', [CompanyController::class, 'toggle'])
        ->name('superadmin.companies.toggle');

    Route::patch('/empresas/{company}/cobro', [CompanyController::class, 'updateBilling'])
        ->name('superadmin.companies.billing');

    Route::post('/empresas/{company}/pagos', [CompanyController::class, 'registerPayment'])
        ->name('superadmin.companies.payments.store');
});


Route::middleware(['auth', 'role:owner'])->group(function () {

    Route::get('/colaboradores', [EmployeeController::class, 'index'])
        ->name('employees.index');

    Route::get('/colaboradores/crear', [EmployeeController::class, 'create'])
        ->name('employees.create');

    Route::post('/colaboradores', [EmployeeController::class, 'store'])
        ->name('employees.store');

    Route::get('/colaboradores/{employee}/editar', [EmployeeController::class, 'edit'])
        ->name('employees.edit');

    Route::put('/colaboradores/{employee}', [EmployeeController::class, 'update'])
        ->name('employees.update');

    Route::delete('/colaboradores/{employee}', [EmployeeController::class, 'destroy'])
        ->name('employees.destroy');

    Route::patch('/colaboradores/{employee}/reactivar', [EmployeeController::class, 'reactivate'])
        ->name('employees.reactivate');

    Route::get('/reportes-asistencia', [AttendanceReportController::class, 'index'])
        ->name('attendance.reports');

    Route::get('/reportes-asistencia/exportar-excel', [AttendanceReportController::class, 'exportExcel'])
        ->name('attendance.reports.export.excel');

    Route::get('/reportes-asistencia/exportar-pdf', [AttendanceReportController::class, 'exportPdf'])
        ->name('attendance.reports.export.pdf');

});

require __DIR__.'/auth.php';





Route::get('/terminal/{token}', [
    AttendanceController::class,
    'terminal'
])->name('attendance.terminal');

Route::post('/terminal/{token}', [
    AttendanceController::class,
    'record'
])->middleware('throttle:10,1')
  ->name('attendance.record');

  Route::post('/terminal/{token}/estado', [
    AttendanceController::class,
    'status'
])->middleware('throttle:10,1')
  ->name('attendance.status');