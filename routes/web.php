<?php

use App\Http\Controllers\RepositoryController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::post('/repository/submit', [RepositoryController::class, 'submit'])
    ->name('repository.submit');

Route::get('/{host}/{owner}/{repo}', [RepositoryController::class, 'show'])
    ->name('repository.show')
    ->where('host', 'github|gitlab|bitbucket');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/settings.php';
