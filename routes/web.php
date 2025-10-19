<?php

use App\Http\Controllers\UserSettingsController;
use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Route::view('dashboard', 'dashboard')
//     ->middleware(['auth', 'verified'])
//     ->name('dashboard');

// Route::view('lapor', 'pages.lapor')
//     ->middleware(['auth', 'verified'])
//     ->name('lapor');

// Route::view('validasi', 'pages.validasi')
//     ->middleware(['auth', 'verified'])
//     ->name('validasi');

Route::view('admin/dashboard', 'admin.dashboard')
    ->middleware(['auth', 'verified', 'admin'])
    ->name('admin.dashboard');

Route::view('admin/map', 'admin.map')
    ->middleware(['auth', 'verified', 'admin'])
    ->name('admin.map');

Route::view('admin/daftarlapor', 'admin.lapor')
    ->middleware(['auth', 'verified', 'admin'])
    ->name('admin.lapor');

$pages = [
    'dashboard' => 'dashboard',
    'DoubleMapTest' => 'test',
    'lapor' => 'pages.lapor',
    'validasi' => 'pages.validasi',
];

foreach ($pages as $uri => $view) {
    Route::view($uri, $view)
        ->middleware(['auth', 'verified'])
        ->name($uri);
}

Route::middleware(['auth'])->group(function () {
    Route::view('user/settings', 'pages.setting')->name('user.settings');

    // Update Profile
    Route::post('user/settings/update', [UserSettingsController::class, 'update'])
        ->name('user.settings.update');

    // Update Password
    Route::post('user/settings/password', [UserSettingsController::class, 'updatePassword'])
        ->name('user.settings.password');
});



Route::middleware(['auth'])->group(function () {
    Route::redirect('admin/settings', 'settings/profile');

    Route::get('admin/settings/profile', Profile::class)->name('settings.profile');
    Route::get('admin/settings/password', Password::class)->name('settings.password');
    Route::get('admin/settings/appearance', Appearance::class)->name('settings.appearance');
});


// Route::view('/', 'pages.beranda')->name('beranda');

require __DIR__ . '/auth.php';
