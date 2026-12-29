<?php

use Bale\Core\Controllers\DashboardSelector;
use Bale\Core\Controllers\MediaController;
use Bale\Core\Controllers\WpMigrationRunStatusController;
use Bale\Core\Livewire\Pages\ActivityLog\Index as ActivityLogIndex;
use Bale\Core\Livewire\Pages\AuthenticationLog\Edit as AuthLogEdit;
use Bale\Core\Livewire\Pages\AuthenticationLog\Index as AuthLogIndex;
use Bale\Core\Livewire\Pages\EntranceGate\Form as EntranceGateForm;
use Bale\Core\Livewire\Pages\EntranceGate\Index as EntranceGateIndex;
use Bale\Core\Livewire\Pages\PermissionManagement\Create as PermissionCreate;
use Bale\Core\Livewire\Pages\PermissionManagement\Edit as PermissionEdit;
use Bale\Core\Livewire\Pages\PermissionManagement\Index as PermissionIndex;
use Bale\Core\Livewire\Pages\RoleManagement\Create as RoleCreate;
use Bale\Core\Livewire\Pages\RoleManagement\Edit as RoleEdit;
use Bale\Core\Livewire\Pages\RoleManagement\Index as RoleIndex;
use Bale\Core\Livewire\Pages\UserManagement\Create;
use Bale\Core\Livewire\Pages\UserManagement\Edit;
use Bale\Core\Livewire\Pages\UserManagement\Index as UserManagementIndex;
use Bale\Core\Livewire\Pages\WpTools\SqlMigrator\Index as SqlMigratorIndex;
use Illuminate\Support\Facades\Route;

// Harus di root domain: scope service worker mengikuti path file-nya.
Route::get('/sw.js', fn () => response()->file(__DIR__.'/../resources/js/sw.js', [
    'Content-Type' => 'text/javascript; charset=utf-8',
    'Cache-Control' => 'no-cache',
]))->name('core.service-worker');

Route::middleware([
    'auth',
    'web',
])->group(function () {
    Route::get('/dashboard', [DashboardSelector::class, 'resolve'])->name('dashboard');
});

// User Management - restricted to users with 'user management' permission
Route::middleware(['auth', 'web', 'permission:user-management.read'])->group(function () {
    Route::get('/user-management', UserManagementIndex::class)->name('user-management');
    Route::get('/user-management/create', Create::class)->name('user-management.create');
    Route::get('/user-management/{id}/edit', Edit::class)->name('user-management.edit');
});

// Permission Management
Route::middleware(['auth', 'web', 'permission:permission.read'])->group(function () {
    Route::get('/permissions', PermissionIndex::class)->name('permission.index');
    Route::get('/permissions/create', PermissionCreate::class)->name('permission.create');
    Route::get('/permissions/{id}/edit', PermissionEdit::class)->name('permission.edit');
});

// Role Management
Route::middleware(['auth', 'web', 'permission:role.read'])->group(function () {
    Route::get('/roles', RoleIndex::class)->name('role.index');
    Route::get('/roles/create', RoleCreate::class)->name('role.create');
    Route::get('/roles/{id}/edit', RoleEdit::class)->name('role.edit');
});

// Authentication Log
Route::middleware(['auth', 'web', 'permission:authentication-log.read'])->group(function () {
    Route::get('/authentication-logs', AuthLogIndex::class)->name('authentication-log');
    Route::get('/authentication-logs/{id}/edit', AuthLogEdit::class)->name('authentication-log.edit');
});

// Activity Log
Route::middleware(['auth', 'web', 'permission:activity-log.read'])->group(function () {
    Route::get('/activity-logs', ActivityLogIndex::class)->name('activity-log');
});

// Login Allowlist (pembatasan IP halaman entrance.gate)
Route::middleware(['auth', 'web', 'permission:entrance-gate.read'])->group(function () {
    Route::get('/security/login-allowlist', EntranceGateIndex::class)->name('entrance-gate');
    Route::get('/security/login-allowlist/create', EntranceGateForm::class)->name('entrance-gate.create');
    Route::get('/security/login-allowlist/{id}/edit', EntranceGateForm::class)->name('entrance-gate.edit');
});

// WP Tools
Route::middleware(['auth', 'web', 'permission:wp-tool.create'])->group(function () {
    Route::get('/wp-tools/sql-migrator', SqlMigratorIndex::class)->name('wp-tools.sql-migrator');
    Route::get('/wp-tools/wp-migrator/runs/{run}', [WpMigrationRunStatusController::class, 'show'])
        ->name('wp-tools.migrator.status');
});

Route::middleware([
    'web',
])->group(function () {
    Route::get('/media/{path}', [MediaController::class, 'show'])
        ->where('path', '.*')
        ->name('media.show');
});
