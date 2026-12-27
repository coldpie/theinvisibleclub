<?php

use App\Http\Controllers\Admin\EntryController;
use App\Http\Controllers\Admin\ImageController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\YearPageController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\YearController;
use Illuminate\Support\Facades\Route;

Route::get('/', [YearController::class, 'latest'])->name('home');
Route::get('/{year}', [YearController::class, 'show'])->whereNumber('year')->name('years.show');
Route::get('/search', SearchController::class)->name('search');
Route::get('/media/{path}', MediaController::class)->where('path', '.+')->name('media');

Route::permanentRedirect('/seen-read-heard', '/2023');
Route::get('/seen-read-heard-{year}', fn (int $year) => redirect()->route('years.show', $year, 301))->whereNumber('year');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/add', [EntryController::class, 'create'])->name('entries.create');
    Route::post('/entries', [EntryController::class, 'store'])->name('entries.store');
    Route::get('/entries/{entry}/edit', [EntryController::class, 'edit'])->name('entries.edit');
    Route::put('/entries/{entry}', [EntryController::class, 'update'])->name('entries.update');
    Route::delete('/entries/{entry}', [EntryController::class, 'destroy'])->name('entries.destroy');
    Route::post('/entries/{entry}/star', [EntryController::class, 'star'])->name('entries.star');
    Route::post('/entries/{entry}/finish', [EntryController::class, 'finish'])->name('entries.finish');

    Route::get('/posts', [AdminPostController::class, 'index'])->name('posts.index');
    Route::get('/posts/create', [AdminPostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [AdminPostController::class, 'store'])->name('posts.store');
    Route::post('/posts/best-of/{year}', [AdminPostController::class, 'draftBestOf'])->whereNumber('year')->name('posts.best-of');
    Route::get('/posts/{post}/edit', [AdminPostController::class, 'edit'])->name('posts.edit');
    Route::put('/posts/{post}', [AdminPostController::class, 'update'])->name('posts.update');
    Route::delete('/posts/{post}', [AdminPostController::class, 'destroy'])->name('posts.destroy');
    Route::post('/images', [ImageController::class, 'store'])->name('images.store');

    Route::get('/{year}/edit', [YearPageController::class, 'edit'])->whereNumber('year')->name('year-pages.edit');
    Route::put('/{year}', [YearPageController::class, 'update'])->whereNumber('year')->name('year-pages.update');
});

Route::get('/{post:slug}', [PostController::class, 'show'])->name('posts.show');
