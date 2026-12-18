<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\PlotController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/campagnes', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::post('/campagnes', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('/campagnes/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::post('/campagnes/{campaign}/traitements', [CampaignController::class, 'storeTreatment'])->name('campaigns.treatments.store');
    Route::post('/campagnes/{campaign}/recoltes', [CampaignController::class, 'storeHarvest'])->name('campaigns.harvests.store');

    Route::get('/activites', [ActivityController::class, 'index'])->name('activities.index');
    Route::post('/activites', [ActivityController::class, 'store'])->name('activities.store');

    Route::get('/finances', [FinanceController::class, 'index'])->name('finance.index');
    Route::post('/depenses', [FinanceController::class, 'storeExpense'])->name('finance.expenses.store');
    Route::post('/recettes', [FinanceController::class, 'storeIncome'])->name('finance.incomes.store');

    Route::get('/administration', [AdminController::class, 'index'])->name('admin.index');
    Route::post('/administration/users', [AdminController::class, 'storeUser'])->name('admin.users.store');
    Route::patch('/administration/users/{user}', [AdminController::class, 'updateUser'])->name('admin.users.update');
    Route::patch('/administration/exploitation', [AdminController::class, 'updateFarm'])->name('admin.farm.update');
    Route::post('/administration/parcelles', [PlotController::class, 'store'])->name('admin.plots.store');

    Route::get('/stocks', [StockController::class, 'index'])->name('stocks.index');
    Route::post('/stocks', [StockController::class, 'store'])->name('stocks.store');
    Route::post('/stocks/ajustement', [StockController::class, 'adjust'])->name('stocks.adjust');
    Route::post('/stocks/consommation', [StockController::class, 'consume'])->name('stocks.consume');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
