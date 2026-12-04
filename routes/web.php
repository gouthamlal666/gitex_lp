<?php

use App\Http\Controllers\LeadController;
use App\Livewire\Admin\Leads;
use App\Livewire\Admin\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Landing page
Route::view('/', 'landing')->name('landing');

// Lead form endpoint (JSON, CSRF-exempt, rate limited)
Route::post('/leads', [LeadController::class, 'store'])->middleware('throttle:leads')->name('leads.store');

// Admin
Route::prefix('admin')->group(function () {
    Route::get('/login', Login::class)->middleware('guest')->name('login');

    Route::middleware('auth')->group(function () {
        Route::get('/', Leads::class)->name('admin.leads');
        Route::get('/leads/export', [LeadController::class, 'export'])->name('admin.leads.export');
        Route::post('/logout', function (Request $request) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        })->name('logout');
    });
});
