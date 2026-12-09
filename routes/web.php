<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminDemandeController;
use App\Http\Controllers\AdminDocumentController;
use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\DemandeEtudianteController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'etudiant.accueil')->name('accueil');
Route::get('/demandes/nouvelle', [DemandeEtudianteController::class, 'create'])->name('demandes.create');
Route::post('/demandes', [DemandeEtudianteController::class, 'store'])->middleware('throttle:depot-demande')->name('demandes.store');
Route::get('/demandes/confirmation', [DemandeEtudianteController::class, 'confirmation'])->name('demandes.confirmation');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('/login', [AdminSessionController::class, 'create'])->name('login');
        Route::post('/login', [AdminSessionController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth:admin')->group(function (): void {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::get('/demandes', [AdminDemandeController::class, 'index'])->name('demandes.index');
        Route::get('/demandes/{demande}', [AdminDemandeController::class, 'show'])->name('demandes.show');
        Route::post('/demandes/{demande}/refuser', [AdminDemandeController::class, 'refuser'])->name('demandes.refuser');
        Route::post('/demandes/{demande}/document/generer', [AdminDocumentController::class, 'generer'])->name('demandes.document.generer');
        Route::get('/demandes/{demande}/document', [AdminDocumentController::class, 'telecharger'])->name('demandes.document.telecharger');
        Route::post('/demandes/{demande}/document/verifier', [AdminDocumentController::class, 'verifier'])->name('demandes.document.verifier');
        Route::post('/demandes/{demande}/accepter', [AdminDocumentController::class, 'accepter'])->name('demandes.accepter');
        Route::post('/logout', [AdminSessionController::class, 'destroy'])->name('logout');
    });
});
