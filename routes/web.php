<?php

use App\Http\Controllers\Admin\DirectoryController;
use App\Http\Controllers\Admin\EventAdminController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\SalesController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketCheckoutController;
use App\Http\Middleware\RequireAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [EventController::class, 'index'])->name('home');
Route::get('/events', [EventController::class, 'catalog'])->name('events.index');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');
Route::post('/events/{event:slug}/checkout', [TicketCheckoutController::class, 'store'])->middleware('auth')->name('events.checkout');

Route::middleware(['auth', 'verified', RequireAdmin::class])->prefix('admin')->name('admin.')->group(function () {
    Route::patch('events/{event}/organizer', [EventAdminController::class, 'assignOrganizer'])->name('organizer');
    Route::post('events/{event}/sections/{section}', [InventoryController::class, 'layout'])->name('layout');
    Route::post('events/{event}/seats/{entry}', [InventoryController::class, 'toggle'])->name('toggle');
    Route::delete('events/{event}/addons/{addon}', [InventoryController::class, 'deleteAddon'])->name('deleteAddon');
    Route::post('events/{event}/addons/{addon?}', [InventoryController::class, 'saveAddon'])->name('saveAddon');
    Route::get('events/{event}/inventory', [InventoryController::class, 'inventory'])->name('inventory');
    Route::post('tickets/check', [SalesController::class, 'check'])->name('check');
    Route::get('tickets', [SalesController::class, 'tickets'])->name('tickets');
    Route::get('payments', [SalesController::class, 'payments'])->name('payments');
    Route::post('orders/{order}/refund', [SalesController::class, 'refund'])->name('refund');
    Route::post('orders/{order}/payment', [SalesController::class, 'payment'])->name('payment');
    Route::get('orders/{order}', [SalesController::class, 'order'])->name('order');
    Route::get('orders', [SalesController::class, 'orders'])->name('orders');
    Route::get('/', [SalesController::class, 'dashboard'])->name('dashboard');
    Route::patch('users/{user}', [DirectoryController::class, 'role'])->name('role');
    Route::get('users', [DirectoryController::class, 'users'])->name('users');
    Route::delete('venues/{venue}', [DirectoryController::class, 'deleteVenue'])->name('deleteVenue');
    Route::post('venues/{venue?}', [DirectoryController::class, 'saveVenue'])->name('saveVenue');
    Route::get('venues', [DirectoryController::class, 'venues'])->name('venues');
    Route::delete('categories/{category}', [DirectoryController::class, 'deleteCategory'])->name('deleteCategory');
    Route::post('categories/{category?}', [DirectoryController::class, 'saveCategory'])->name('saveCategory');
    Route::get('categories', [DirectoryController::class, 'categories'])->name('categories');
    Route::get('/events', [EventAdminController::class, 'index'])->name('events.index');
    Route::get('/events/create', [EventAdminController::class, 'create'])->name('events.create');
    Route::post('/events', [EventAdminController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventAdminController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [EventAdminController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventAdminController::class, 'destroy'])->name('events.destroy');
    Route::post('/events/{event}/orders/{ticketOrder}/cancel', [EventAdminController::class, 'cancelOrder'])->name('events.orders.cancel');
});

Route::get('/profile', [ProfileController::class, 'show'])
    ->middleware(['auth'])
    ->name('profile');
Route::post('/profile/orders/{ticketOrder}/cancel', [ProfileController::class, 'cancelOrder'])
    ->middleware(['auth'])
    ->name('profile.orders.cancel');

require __DIR__.'/auth.php';

Route::post('/profile/orders/{ticketOrder}/confirm', [TicketCheckoutController::class, 'confirm'])
    ->middleware('auth')->name('profile.orders.confirm');

Route::get('/bel/{ticketOrder:reference}', [TicketCheckoutController::class, 'payment'])
    ->middleware('auth')->name('orders.bel');
