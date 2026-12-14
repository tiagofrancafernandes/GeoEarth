<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GeoFolderController;
use App\Http\Controllers\GeoLayerController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureWorkspaceSelected;
use Illuminate\Support\Facades\Route;

Route::get('/', [MapController::class, 'index'])->name('map.index');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');
Route::get('/layers/{layer}/file', [GeoLayerController::class, 'file'])->name('layers.file');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Workspaces
    Route::get('/workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
    Route::post('/workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
    Route::post('/workspaces/{workspace}/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');
    Route::post('/workspaces/{workspace}/members', [WorkspaceController::class, 'inviteMember'])->name('workspaces.members.invite');
    Route::patch('/workspaces/{workspace}/members/{user}', [WorkspaceController::class, 'updateMemberRole'])->name('workspaces.members.update');
    Route::delete('/workspaces/{workspace}/members/{user}', [WorkspaceController::class, 'removeMember'])->name('workspaces.members.remove');
    Route::post('/workspaces/{workspace}/transfer-ownership', [WorkspaceController::class, 'transferOwnership'])->name('workspaces.transfer-ownership');

    // User & Permission Management (super-admin only)
    Route::middleware('role:super-admin')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/permissions', [UserManagementController::class, 'updatePermissions'])->name('users.permissions.update');
    });

    // Layer Config & Folders/Layers (requires selected workspace)
    Route::middleware(EnsureWorkspaceSelected::class)->group(function () {
        Route::get('/layer-config', [GeoLayerController::class, 'index'])->name('layers.index');

        Route::post('/layers', [GeoLayerController::class, 'store'])->name('layers.store');
        Route::post('/layers/reorder', [GeoLayerController::class, 'reorder'])->name('layers.reorder');
        Route::patch('/layers/bulk-toggle', [GeoLayerController::class, 'bulkToggle'])->name('layers.bulk-toggle');
        Route::patch('/layers/{layer}', [GeoLayerController::class, 'update'])->name('layers.update');
        Route::patch('/layers/{layer}/toggle', [GeoLayerController::class, 'toggleVisibility'])->name('layers.toggle');
        Route::patch('/layers/{layer}/toggle-home', [GeoLayerController::class, 'toggleHome'])->name('layers.toggle-home');
        Route::delete('/layers/{layer}', [GeoLayerController::class, 'destroy'])->name('layers.destroy');

        Route::post('/folders', [GeoFolderController::class, 'store'])->name('folders.store');
        Route::post('/folders/reorder', [GeoFolderController::class, 'reorder'])->name('folders.reorder');
        Route::patch('/folders/{folder}', [GeoFolderController::class, 'update'])->name('folders.update');
        Route::patch('/folders/{folder}/toggle-home', [GeoFolderController::class, 'toggleHome'])->name('folders.toggle-home');
        Route::delete('/folders/{folder}', [GeoFolderController::class, 'destroy'])->name('folders.destroy');
    });
});
