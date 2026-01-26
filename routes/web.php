<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\TaskListController;
use App\Http\Controllers\TaskListXhrController;
use App\Http\Controllers\TasksXhrController;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
Auth::routes(['register' => false]);

Route::get('/', function () {
    return redirect()->route('home');
});

Route::middleware('auth')->group(function () {
    Route::prefix('xhr')->group(function () {
        Route::prefix('v1')->group(function () {
            Route::get('lists', [TaskListXhrController::class, 'index']);
            Route::get('list/{id}', [TaskListXhrController::class, 'show']);
            Route::get('tasks', [TasksXhrController::class, 'index']);
            Route::post('task', [TasksXhrController::class, 'create']);
            Route::post('task/{id}/edit', [TasksXhrController::class, 'update']);
            Route::post('task/{id}/delete', [TasksXhrController::class, 'delete']);
        });
    });

    Route::get('home', [HomeController::class, 'index'])->name('home');
    Route::get('lists', [TaskListController::class, 'index'])->name('lists');
    Route::post('list', [TaskListController::class, 'create']);
    Route::get('list/{id}', [TaskListController::class, 'show']);
    Route::post('list/{id}/delete', [TaskListController::class, 'destroy'])->name('list.delete');
    Route::get('users', [UsersController::class, 'index'])->name('users');
    Route::post('user', [UsersController::class, 'create']);
    Route::get('user/{id}/edit', [UsersController::class, 'edit'])->name('user.edit');
    Route::post('user/{id}', [UsersController::class, 'update'])->name('user.update');
    Route::post('user/{id}/delete', [UsersController::class, 'destroy'])->name('user.delete');
});
