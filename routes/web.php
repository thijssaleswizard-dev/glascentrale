<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExecutionController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RobawsController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/role-switch', [DashboardController::class, 'switchRole'])->name('role.switch');

// Projecten, Opname & Calculatie
Route::prefix('projecten')->name('projects.')->group(function () {
    Route::get('/', [ProjectController::class, 'index'])->name('index');
    Route::post('/', [ProjectController::class, 'store'])->name('store');
    Route::get('/{project}', [ProjectController::class, 'show'])->name('show');
    Route::put('/{project}', [ProjectController::class, 'update'])->name('update');

    Route::post('/{project}/elementen', [ProjectController::class, 'storeElement'])->name('elements.store');
    Route::put('/{project}/elementen/{element}', [ProjectController::class, 'updateElement'])->name('elements.update');
    Route::delete('/{project}/elementen/{element}', [ProjectController::class, 'destroyElement'])->name('elements.destroy');
    Route::post('/{project}/elementen/{element}/herbevestig', [ProjectController::class, 'confirmReconfirmation'])->name('elements.reconfirm');
    Route::post('/{project}/elementen/{element}/bestelmaat', [ProjectController::class, 'confirmOrderMeasurement'])->name('elements.confirm-measurement');
    Route::post('/{project}/bestelmaten-alles', [ProjectController::class, 'confirmAllMeasurements'])->name('elements.confirm-all-measurements');

    Route::post('/{project}/versies', [ProjectController::class, 'createVersion'])->name('versions.store');
    Route::post('/{project}/werkpakket', [ProjectController::class, 'generateWorkPackage'])->name('work-package.generate');
    Route::get('/{project}/offerte/{version?}', [ProjectController::class, 'printOffer'])->name('print-offer');
});

// Werkvoorbereiding & Leveranciersbestellingen
Route::prefix('bestellingen')->name('orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::post('/project/{project}/genereer', [OrderController::class, 'generateProposals'])->name('generate');
    Route::get('/{order}', [OrderController::class, 'show'])->name('show');
    Route::post('/{order}/vrijgeven', [OrderController::class, 'release'])->name('release');
    Route::put('/{order}/status', [OrderController::class, 'updateStatus'])->name('update-status');
    Route::get('/{order}/print', [OrderController::class, 'printOrder'])->name('print');
    Route::get('/{order}/csv', [OrderController::class, 'exportCsv'])->name('csv');
});

// Personeelsplanning & Materieel
Route::prefix('planning')->name('planning.')->group(function () {
    Route::get('/', [PlanningController::class, 'index'])->name('index');
    Route::post('/check-conflicten', [PlanningController::class, 'checkConflicts'])->name('check');
    Route::post('/', [PlanningController::class, 'store'])->name('store');
    Route::post('/{schedule}/definitief', [PlanningController::class, 'promoteDefinitive'])->name('promote');
    Route::post('/verlof', [PlanningController::class, 'storeLeave'])->name('leave.store');
});

// Mobiele Monteur App / Uitvoering
Route::prefix('uitvoering')->name('execution.')->group(function () {
    Route::get('/', [ExecutionController::class, 'index'])->name('index');
    Route::post('/project/{project}/log', [ExecutionController::class, 'storeLog'])->name('log.store');
});

// AI Assistent met menselijke controle
Route::prefix('ai')->name('ai.')->group(function () {
    Route::get('/', [AiController::class, 'index'])->name('index');
    Route::post('/aanvraag-uitlezen', [AiController::class, 'parseInquiry'])->name('parse-inquiry');
    Route::post('/aanvraag/{extraction}/bevestigen', [AiController::class, 'confirmInquiry'])->name('confirm-inquiry');
    Route::post('/bevestiging-vergelijken', [AiController::class, 'compareConfirmation'])->name('compare-confirmation');
    Route::post('/bevestiging/{extraction}/beslissen', [AiController::class, 'decideConfirmation'])->name('decide-confirmation');
    Route::post('/fotomaat-schatten', [AiController::class, 'estimatePhoto'])->name('estimate-photo');
    Route::post('/fotomaat/{extraction}/koppelen', [AiController::class, 'attachPhotoToProject'])->name('attach-photo');
});

// Robaws Koppeling
Route::prefix('robaws')->name('robaws.')->group(function () {
    Route::get('/', [RobawsController::class, 'index'])->name('index');
    Route::post('/sync', [RobawsController::class, 'sync'])->name('sync');
    Route::post('/retry/{log}', [RobawsController::class, 'retry'])->name('retry');
});

// Beheer, Prijslijsten, Regelset, Auditlog & Export
Route::prefix('beheer')->name('settings.')->group(function () {
    Route::get('/', [SettingsController::class, 'index'])->name('index');
    Route::post('/prijslijsten', [SettingsController::class, 'storePriceList'])->name('price-lists.store');
    Route::put('/prijslijsten/{priceList}', [SettingsController::class, 'updatePriceList'])->name('price-lists.update');
    Route::post('/prijslijsten/{priceList}/activeren', [SettingsController::class, 'activatePriceList'])->name('price-lists.activate');
    Route::get('/export-csv', [SettingsController::class, 'exportCsv'])->name('export-csv');
});
