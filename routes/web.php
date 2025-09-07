<?php

use App\Http\Controllers\MapController;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('admin/login');
});
Route::get('/mapa', [MapController::class, 'index'])->name('map');