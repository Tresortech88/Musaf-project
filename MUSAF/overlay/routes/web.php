<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CinetPayController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('catalog');
Route::get('/p/{product:slug}', [CatalogController::class, 'show'])->name('product');
Route::post('/p/{product:slug}/commander', [OrderController::class, 'store'])->name('order.store');

Route::get('/suivi/{token}', [OrderController::class, 'track'])->name('order.track');
Route::post('/suivi/{token}/solde', [OrderController::class, 'payBalance'])->name('order.balance');
Route::post('/suivi/{token}/annuler', [OrderController::class, 'cancel'])->name('order.cancel');
Route::post('/suivi/{token}/signaler', [OrderController::class, 'dispute'])->name('order.dispute');

Route::match(['get', 'post'], '/cinetpay/notify', [CinetPayController::class, 'notify'])->name('cinetpay.notify');
Route::match(['get', 'post'], '/cinetpay/retour/{tx}', [CinetPayController::class, 'back'])->name('cinetpay.return');

Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login');
Route::post('/connexion', [AuthController::class, 'login']);
Route::get('/inscription/{role}', [AuthController::class, 'showRegister'])->name('register');
Route::post('/inscription/{role}', [AuthController::class, 'register']);
Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout');
Route::get('/espace', [AuthController::class, 'space'])->middleware('auth')->name('space');
