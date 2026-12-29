<?php

use App\Http\Controllers\LocationsController;
use App\Http\Controllers\WarehouseStocktakeMobileController;
use App\Http\Controllers\WarehouseStocktakesController;
use App\Http\Controllers\WarehouseTransfersController;
use Illuminate\Support\Facades\Route;
use Tabuna\Breadcrumbs\Trail;

Route::group(['middleware' => ['auth']], function () {
    Route::get('warehouse-stocktakes', [WarehouseStocktakesController::class, 'index'])->name('warehouse-stocktakes.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('home', route('home'))->push(trans('stocktakes.title'), route('warehouse-stocktakes.index')));
    Route::get('warehouse-stocktakes/create', [WarehouseStocktakesController::class, 'create'])->name('warehouse-stocktakes.create')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('warehouse-stocktakes.index')->push(trans('stocktakes.new')));
    Route::post('warehouse-stocktakes', [WarehouseStocktakesController::class, 'store'])->name('warehouse-stocktakes.store');
    Route::controller(WarehouseStocktakeMobileController::class)->prefix('warehouse-stocktakes/{stocktake}')->name('warehouse-stocktakes.')->group(function () {
        Route::get('mobile', 'index')->name('mobile')
            ->breadcrumbs(fn (Trail $trail, $stocktake) => $trail->parent('warehouse-stocktakes.show', $stocktake)->push(trans('field.title')));
        Route::get('mobile/manifest', 'manifest')->name('manifest');
        Route::post('mobile/sync', 'sync')->name('sync');
        Route::get('photos/{photo}', 'photo')->name('photo')->whereNumber('photo');
    });
    Route::get('warehouse-stocktakes/{stocktake}/export', [WarehouseStocktakesController::class, 'export'])->name('warehouse-stocktakes.export');
    Route::post('warehouse-stocktakes/{stocktake}/scan', [WarehouseStocktakesController::class, 'scan'])->name('warehouse-stocktakes.scan');
    Route::post('warehouse-stocktakes/{stocktake}/counts', [WarehouseStocktakesController::class, 'bulkCount'])->name('warehouse-stocktakes.bulk-count');
    Route::get('warehouse-stocktakes/{stocktake}/reconciliation', [WarehouseStocktakesController::class, 'reconciliation'])->name('warehouse-stocktakes.reconciliation')
        ->breadcrumbs(fn (Trail $trail, $stocktake) => $trail->parent('warehouse-stocktakes.show', $stocktake)->push(trans('stocktakes.reconcile')));
    Route::post('warehouse-stocktakes/{stocktake}/reconciliation', [WarehouseStocktakesController::class, 'reconcile'])->name('warehouse-stocktakes.reconcile');
    Route::post('warehouse-stocktakes/{stocktake}/items/{item}', [WarehouseStocktakesController::class, 'countItem'])->name('warehouse-stocktakes.count');
    Route::post('warehouse-stocktakes/{stocktake}/extras', [WarehouseStocktakesController::class, 'extra'])->name('warehouse-stocktakes.extra');
    Route::post('warehouse-stocktakes/{stocktake}/refresh', [WarehouseStocktakesController::class, 'refresh'])->name('warehouse-stocktakes.refresh');
    Route::post('warehouse-stocktakes/{stocktake}/submit', [WarehouseStocktakesController::class, 'submit'])->name('warehouse-stocktakes.submit');
    Route::post('warehouse-stocktakes/{stocktake}/reopen', [WarehouseStocktakesController::class, 'reopen'])->name('warehouse-stocktakes.reopen');
    Route::post('warehouse-stocktakes/{stocktake}/approve', [WarehouseStocktakesController::class, 'approve'])->name('warehouse-stocktakes.approve');
    Route::post('warehouse-stocktakes/{stocktake}/cancel', [WarehouseStocktakesController::class, 'cancel'])->name('warehouse-stocktakes.cancel');
    Route::get('warehouse-stocktakes/{stocktake}', [WarehouseStocktakesController::class, 'show'])->name('warehouse-stocktakes.show')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('warehouse-stocktakes.index')->push(trans('stocktakes.details')));

    Route::get('warehouse-transfers', [WarehouseTransfersController::class, 'index'])
        ->name('warehouse-transfers.index')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('home', route('home'))->push(trans('general.warehouse_transfers'), route('warehouse-transfers.index')));
    Route::get('warehouse-transfers/create', [WarehouseTransfersController::class, 'create'])
        ->name('warehouse-transfers.create')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('warehouse-transfers.index')->push(trans('general.warehouse_transfer_new')));
    Route::get('warehouse-transfers/inventory', [WarehouseTransfersController::class, 'inventory'])
        ->name('warehouse-transfers.inventory');
    Route::get('warehouse-transfers/{warehouseTransfer}', [WarehouseTransfersController::class, 'show'])
        ->name('warehouse-transfers.show')
        ->breadcrumbs(fn (Trail $trail) => $trail->parent('warehouse-transfers.index')->push(trans('general.warehouse_transfer_details')));
    Route::post('warehouse-transfers', [WarehouseTransfersController::class, 'store'])->name('warehouse-transfers.store');
    Route::post('warehouse-transfers/{warehouseTransfer}/approve', [WarehouseTransfersController::class, 'approve'])->name('warehouse-transfers.approve');
    Route::post('warehouse-transfers/{warehouseTransfer}/reject', [WarehouseTransfersController::class, 'reject'])->name('warehouse-transfers.reject');
    Route::post('warehouse-transfers/{warehouseTransfer}/cancel', [WarehouseTransfersController::class, 'cancel'])->name('warehouse-transfers.cancel');
});

Route::group(['prefix' => 'locations', 'middleware' => ['auth']], function () {

    Route::post(
        'bulkdelete',
        [LocationsController::class, 'postBulkDelete']
    )->name('locations.bulkdelete.show');

    Route::post(
        'bulkedit',
        [LocationsController::class, 'postBulkDeleteStore']
    )->name('locations.bulkdelete.store');

    Route::post(
        '{location}/restore',
        [LocationsController::class, 'postRestore']
    )->where('location', '[0-9]+')
        ->name('locations.restore')->withTrashed();

    Route::get('{locationId}/clone',
        [LocationsController::class, 'getClone']
    )->where('locationId', '[0-9]+')
        ->name('clone/location');

    Route::get(
        '{locationId}/printassigned',
        [LocationsController::class, 'print_assigned']
    )->where('locationId', '[0-9]+')
        ->name('locations.print_assigned');

    Route::get(
        '{locationId}/printallassigned',
        [LocationsController::class, 'print_all_assigned']
    )->where('locationId', '[0-9]+')
        ->name('locations.print_all_assigned');

});

Route::resource('locations', LocationsController::class, [
    'middleware' => ['auth'],
])->withTrashed();
