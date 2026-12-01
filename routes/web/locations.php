<?php

use App\Http\Controllers\LocationsController;
use App\Http\Controllers\WarehouseTransfersController;
use Illuminate\Support\Facades\Route;
use Tabuna\Breadcrumbs\Trail;

Route::group(['middleware' => ['auth']], function () {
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
