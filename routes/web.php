<?php

use App\Http\Controllers\GeoFolderController;
use App\Http\Controllers\GeoLayerController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MapController::class, 'index'])->name('map.index');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/cadastro', [GeoLayerController::class, 'index'])->name('layers.index');

Route::post('/layers', [GeoLayerController::class, 'store'])->name('layers.store');
Route::patch('/layers/{layer}', [GeoLayerController::class, 'update'])->name('layers.update');
Route::patch('/layers/{layer}/toggle', [GeoLayerController::class, 'toggleVisibility'])->name('layers.toggle');
Route::delete('/layers/{layer}', [GeoLayerController::class, 'destroy'])->name('layers.destroy');
Route::get('/layers/{layer}/file', [GeoLayerController::class, 'file'])->name('layers.file');

Route::post('/folders', [GeoFolderController::class, 'store'])->name('folders.store');
Route::patch('/folders/{folder}', [GeoFolderController::class, 'update'])->name('folders.update');
Route::delete('/folders/{folder}', [GeoFolderController::class, 'destroy'])->name('folders.destroy');
