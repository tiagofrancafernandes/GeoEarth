<?php

use App\Http\Controllers\GeoFolderController;
use App\Http\Controllers\GeoLayerController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MapController::class, 'index'])->name('map.index');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/layer-config', [GeoLayerController::class, 'index'])->name('layers.index');

Route::post('/layers', [GeoLayerController::class, 'store'])->name('layers.store');
Route::post('/layers/reorder', [GeoLayerController::class, 'reorder'])->name('layers.reorder');
Route::patch('/layers/bulk-toggle', [GeoLayerController::class, 'bulkToggle'])->name('layers.bulk-toggle');
Route::patch('/layers/{layer}', [GeoLayerController::class, 'update'])->name('layers.update');
Route::patch('/layers/{layer}/toggle', [GeoLayerController::class, 'toggleVisibility'])->name('layers.toggle');
Route::patch('/layers/{layer}/toggle-home', [GeoLayerController::class, 'toggleHome'])->name('layers.toggle-home');
Route::delete('/layers/{layer}', [GeoLayerController::class, 'destroy'])->name('layers.destroy');
Route::get('/layers/{layer}/file', [GeoLayerController::class, 'file'])->name('layers.file');

Route::post('/folders', [GeoFolderController::class, 'store'])->name('folders.store');
Route::post('/folders/reorder', [GeoFolderController::class, 'reorder'])->name('folders.reorder');
Route::patch('/folders/{folder}', [GeoFolderController::class, 'update'])->name('folders.update');
Route::patch('/folders/{folder}/toggle-home', [GeoFolderController::class, 'toggleHome'])->name('folders.toggle-home');
Route::delete('/folders/{folder}', [GeoFolderController::class, 'destroy'])->name('folders.destroy');
