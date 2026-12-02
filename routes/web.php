<?php

use App\Http\Controllers\BlogCommentController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/home', [HomeController::class, 'index'])->name('home');

Route::get('/about', function () {
    return view('about.show');
})->name('about');

Route::resource('blog', BlogController::class)
    ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
Route::post('/blog/{blog}/comments', [BlogCommentController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('blog.comments.store');
Route::resource('portfolio', PortfolioController::class)
    ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);

Route::get('/dbconn', function () {
    return view('dbconn');
});
