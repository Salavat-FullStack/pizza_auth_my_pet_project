<?php

use App\Http\Controllers\ShopController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/add-shope', [ShopController::class, 'addShope'])->name('addShope');
Route::post('/all-shope', [ShopController::class, 'allShope'])->name('allShope');
Route::post('/clear-basket', [ShopController::class, 'clearBasket']);


Route::get('/register', function () {
    return view('user.store');
});
Route::get('/login', function () {
    return view('user.login');
});
Route::get('/me',function () {
    return view('me');
});

Route::post('/register', [UserController::class, 'register'])->name('create.user');
Route::post('/login', [UserController::class, 'login'])->name('login');
Route::get('/logout', [UserController::class, 'logout'])->name('logout');
Route::post('/me', [UserController::class, 'me'])->name('me');
Route::post('/returnUser', [UserController::class, 'returnUser'])->name('returnUser');
Route::post('/updateAvatar', [UserController::class, 'updateAvatar'])->name('updateAvatar');