<?php

use App\Http\Controllers\C_Account;
use App\Http\Controllers\C_Auth;
use App\Http\Controllers\C_Dashboard;
use App\Http\Controllers\C_SuperadminAccess;
use App\Http\Controllers\C_SuperadminActivityLog;
use App\Http\Controllers\C_SuperadminMaster;
use App\Http\Controllers\C_SuperadminStorage;
use App\Http\Controllers\C_SuperadminUser;
use App\Http\Controllers\C_SjHrcReceipt;
use App\Http\Controllers\C_SjHrcReport;
use App\Http\Controllers\C_SjHrcValidation;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return match (auth()->user()->role?->slug) {
            'superadmin' => redirect()->route('superadmin.dashboard'),
            'admin' => redirect()->route('admin.dashboard'),
            'vendor' => redirect()->route('vendor.dashboard'),
            default => redirect()->route('login'),
        };
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [C_Auth::class, 'showLogin'])->name('login');
    Route::post('/login', [C_Auth::class, 'login'])->middleware('throttle:5,1')->name('login.post');
});

Route::post('/logout', [C_Auth::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/account', [C_Account::class, 'edit'])->name('account.edit');
    Route::put('/account', [C_Account::class, 'update'])->name('account.update');
});

Route::middleware(['auth', 'role:superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/dashboard', [C_Dashboard::class, 'superadmin'])->name('dashboard');

        Route::get('/users', [C_SuperadminUser::class, 'index'])->name('users.index');
        Route::post('/users', [C_SuperadminUser::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [C_SuperadminUser::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [C_SuperadminUser::class, 'destroy'])->name('users.destroy');

        Route::get('/logs', [C_SuperadminActivityLog::class, 'index'])->name('logs.index');

        Route::get('/master', [C_SuperadminMaster::class, 'index'])->name('master.index');
        Route::post('/master/roles', [C_SuperadminMaster::class, 'storeRole'])->name('master.roles.store');
        Route::put('/master/roles/{role}', [C_SuperadminMaster::class, 'updateRole'])->name('master.roles.update');
        Route::delete('/master/roles/{role}', [C_SuperadminMaster::class, 'destroyRole'])->name('master.roles.destroy');
        Route::post('/master/suppliers', [C_SuperadminMaster::class, 'storeSupplier'])->name('master.suppliers.store');
        Route::put('/master/suppliers/{supplier}', [C_SuperadminMaster::class, 'updateSupplier'])->name('master.suppliers.update');
        Route::delete('/master/suppliers/{supplier}', [C_SuperadminMaster::class, 'destroySupplier'])->name('master.suppliers.destroy');

        Route::get('/access', [C_SuperadminAccess::class, 'index'])->name('access.index');
        Route::put('/access/roles/{role}', [C_SuperadminAccess::class, 'syncRole'])->name('access.sync');

        Route::middleware('permission:superadmin.storage')->group(function () {
            Route::get('/storage', [C_SuperadminStorage::class, 'index'])->name('storage.index');
            Route::put('/storage/path', [C_SuperadminStorage::class, 'updatePath'])->name('storage.path');
            Route::post('/storage/migrate', [C_SuperadminStorage::class, 'migrate'])->name('storage.migrate');
        });
    });

Route::middleware(['auth', 'role:admin', 'permission:dashboard'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [C_Dashboard::class, 'admin'])->name('dashboard');
    });

Route::middleware(['auth', 'role:vendor', 'permission:dashboard'])
    ->prefix('vendor')
    ->name('vendor.')
    ->group(function () {
        Route::get('/dashboard', [C_Dashboard::class, 'vendor'])->name('dashboard');
    });

Route::middleware([
    'auth',
    'exclude-role:superadmin',
    'permission:laporan-penerimaan-sj-hrc',
])
    ->prefix('sj-hrc/report')
    ->name('sj-hrc.report.')
    ->group(function () {
        Route::get('/', [C_SjHrcReport::class, 'index'])->name('index');
        Route::get('/receipts/{receipt}', [C_SjHrcReport::class, 'show'])
            ->whereNumber('receipt')
            ->name('receipts.show');
        Route::get('/receipts/{receipt}/images/{image}', [C_SjHrcReport::class, 'image'])
            ->whereNumber('receipt')
            ->whereNumber('image')
            ->name('images.show');
    });

Route::middleware([
    'auth',
    'exclude-role:superadmin',
    'permission:validasi-sj-hrc',
])
    ->prefix('sj-hrc/validation')
    ->name('sj-hrc.validation.')
    ->group(function () {
        Route::get('/', [C_SjHrcValidation::class, 'index'])->name('index');
        Route::put('/{receipt}', [C_SjHrcValidation::class, 'update'])
            ->middleware('permission:validasi-sj-hrc,update')
            ->whereNumber('receipt')
            ->name('update');
        Route::patch('/{receipt}/toggle-validation', [C_SjHrcValidation::class, 'toggleValidation'])
            ->middleware('permission:validasi-sj-hrc,update')
            ->whereNumber('receipt')
            ->name('toggle');
        Route::get('/export', [C_SjHrcValidation::class, 'export'])->name('export');
        Route::get('/export-pdf', [C_SjHrcValidation::class, 'exportPdf'])->name('export-pdf');
        Route::get('/export-photos', [C_SjHrcValidation::class, 'exportPhotos'])->name('export-photos');
        Route::get('/{receipt}/pdf', [C_SjHrcValidation::class, 'pdf'])
            ->whereNumber('receipt')
            ->name('pdf');
        Route::get('/{receipt}/photo', [C_SjHrcValidation::class, 'photo'])
            ->whereNumber('receipt')
            ->name('photo');
        Route::get('/{receipt}/image', [C_SjHrcValidation::class, 'image'])
            ->whereNumber('receipt')
            ->name('image');
    });

Route::middleware([
    'auth',
    'exclude-role:superadmin',
    'permission:input-penerimaan-sj-hrc-tml',
])
    ->prefix('sj-hrc')
    ->name('sj-hrc.')
    ->group(function () {
        Route::get('/', [C_SjHrcReceipt::class, 'index'])->name('index');
        Route::get('/create', [C_SjHrcReceipt::class, 'create'])
            ->middleware('permission:input-penerimaan-sj-hrc-tml,create')
            ->name('create');
        Route::post('/', [C_SjHrcReceipt::class, 'store'])
            ->middleware('permission:input-penerimaan-sj-hrc-tml,create')
            ->name('store');
        Route::get('/{receipt}', [C_SjHrcReceipt::class, 'show'])->whereNumber('receipt')->name('show');
        Route::get('/{receipt}/edit', [C_SjHrcReceipt::class, 'edit'])
            ->middleware('permission:input-penerimaan-sj-hrc-tml,update')
            ->whereNumber('receipt')
            ->name('edit');
        Route::put('/{receipt}', [C_SjHrcReceipt::class, 'update'])
            ->middleware('permission:input-penerimaan-sj-hrc-tml,update')
            ->whereNumber('receipt')
            ->name('update');
        Route::delete('/{receipt}', [C_SjHrcReceipt::class, 'destroy'])
            ->middleware('permission:input-penerimaan-sj-hrc-tml,delete')
            ->whereNumber('receipt')
            ->name('destroy');
        Route::get('/images/{image}', [C_SjHrcReceipt::class, 'image'])
            ->whereNumber('image')
            ->name('images.show');
    });
