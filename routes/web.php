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
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return match (auth()->user()->role?->slug) {
            'superadmin' => redirect()->route('superadmin.dashboard'),
            'admin' => redirect()->route('admin.dashboard'),
            'mitrakerja' => redirect()->route('mitrakerja.dashboard'),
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

Route::middleware(['auth', 'role:mitrakerja', 'permission:dashboard'])
    ->prefix('mitrakerja')
    ->name('mitrakerja.')
    ->group(function () {
        Route::get('/dashboard', [C_Dashboard::class, 'mitrakerja'])->name('dashboard');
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
        Route::get('/export', [C_SjHrcReport::class, 'export'])->name('export');
        Route::get('/export-pdf', [C_SjHrcReport::class, 'exportPdf'])->name('export-pdf');
        Route::get('/receipts/{receipt}', [C_SjHrcReport::class, 'show'])
            ->whereNumber('receipt')
            ->name('receipts.show');
        Route::get('/receipts/{receipt}/images/{image}', [C_SjHrcReport::class, 'image'])
            ->whereNumber('receipt')
            ->whereNumber('image')
            ->name('images.show');
        Route::get('/receipts/{receipt}/pdf', [C_SjHrcReport::class, 'pdf'])
            ->whereNumber('receipt')
            ->name('receipts.pdf');
        Route::put('/items/{item}', [C_SjHrcReport::class, 'updateItem'])
            ->middleware('permission:laporan-penerimaan-sj-hrc,update')
            ->whereNumber('item')
            ->name('items.update');
        Route::delete('/items/{item}', [C_SjHrcReport::class, 'destroyItem'])
            ->middleware('permission:laporan-penerimaan-sj-hrc,delete')
            ->whereNumber('item')
            ->name('items.destroy');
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
