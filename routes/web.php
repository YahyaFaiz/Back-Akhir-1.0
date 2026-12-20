<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GeofenceController;
use App\Http\Controllers\PublicReportController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// ── HALAMAN PUBLIK & PELAPOR ──────────────────────────────────────────
Route::get('/', [PublicReportController::class, 'index'])->name('home');
Route::view('/offline', 'offline')->name('offline');
Route::middleware('auth')->group(function () {
    Route::get('lapor', [PublicReportController::class, 'create'])->name('lapor');
    Route::post('/lapor', [PublicReportController::class, 'store'])->name('lapor.store');
    Route::post('/lapor/check-duplicate', [PublicReportController::class, 'checkDuplicate'])->name('lapor.check-duplicate');
    Route::post('/lapor/duplicate/{report}/support', [PublicReportController::class, 'supportDuplicate'])->name('lapor.duplicate.support');
    Route::post('/validasi/{report}/vote', [PublicReportController::class, 'vote'])->name('validasi.vote');
});
Route::get('validasi', [PublicReportController::class, 'validasi'])->name('validasi');
Route::get('riwayat-laporan', [PublicReportController::class, 'riwayat'])->name('riwayat-laporan');
Route::get('riwayat', [PublicReportController::class, 'riwayat'])->name('riwayat');
Route::get('/api/categories', [PublicReportController::class, 'getCategories']);
Route::get('/api/geo/resolve', [PublicReportController::class, 'resolveLocation'])->name('api.geo.resolve');

// ── HALAMAN KHUSUS USER (PELAPOR TERAUTENTIKASI) ──────────────────────
Route::middleware(['auth', 'user'])->group(function () {
    Route::get('lapor/riwayat/{report?}', [PublicReportController::class, 'riwayat'])->name('user.riwayat');
    Route::get('lapor/settings', [PublicReportController::class, 'settings'])->name('user.settings');
    Route::put('lapor/settings/profile', [PublicReportController::class, 'updateProfile'])->name('user.settings.profile');
    Route::put('lapor/settings/password', [PublicReportController::class, 'updatePassword'])->name('user.settings.password');
});

Route::middleware(['auth', 'verified', 'admin'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('rekapitulasi', [ReportController::class, 'rekapitulasi'])->name('rekapitulasi');
    Route::get('rekapitulasi/cetak', [ReportController::class, 'cetakRekapitulasi'])->name('rekapitulasi.cetak');
    Route::get('rekapitulasi/spk', [ReportController::class, 'cetakSpkKolektif'])->name('rekapitulasi.spk');
    Route::get('rekapitulasi/spk/{report}', [ReportController::class, 'cetakSpkSatuan'])->name('rekapitulasi.spk.single');
    Route::get('rekapitulasi/export', [ReportController::class, 'exportRekapitulasi'])->name('rekapitulasi.export');

    // Laporan Masuk (Admin)
    Route::get('laporanmasuk', [ReportController::class, 'index'])->name('laporanmasuk');
    Route::post('laporanmasuk/{report}/moderate', [ReportController::class, 'moderate'])->name('laporanmasuk.moderate');
    Route::put('laporanmasuk/{report}/bmn', [ReportController::class, 'updateBmn'])->name('laporanmasuk.bmn');
    Route::delete('laporanmasuk/{report}', [ReportController::class, 'destroy'])->name('laporanmasuk.destroy');
});

// ─── Pemetaan Wilayah / Geofence Management ─────────────────────────
Route::middleware(['auth', 'verified', 'admin'])->group(function () {
    // Main page
    Route::get('pemetaanwilayah', [GeofenceController::class, 'index'])->name('pemetaanwilayah');

    // CRUD API endpoints
    Route::post('geofence', [GeofenceController::class, 'store'])->name('geofence.store');
    Route::put('geofence/{geofence}', [GeofenceController::class, 'update'])->name('geofence.update');
    Route::delete('geofence/{geofence}', [GeofenceController::class, 'destroy'])->name('geofence.destroy');
});

// ─── Kategori & Objek Management ────────────────────────────────────
Route::middleware(['auth', 'verified', 'admin'])->group(function () {
    Route::get('kelolaketegori', [CategoryController::class, 'index'])->name('kelolaketegori');

    // Kategori Utama
    Route::post('category', [CategoryController::class, 'store'])->name('category.store');
    Route::put('category/{category}', [CategoryController::class, 'update'])->name('category.update');
    Route::patch('category/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('category.toggle-status');
    Route::delete('category/{category}', [CategoryController::class, 'destroy'])->name('category.destroy');

    // Chip Objek pada Kategori Utama
    Route::post('category/{category}/objects', [CategoryController::class, 'storeObject'])->name('category.objects.store');
    Route::put('category/{category}/objects/{objectIndex}', [CategoryController::class, 'updateObject'])->whereNumber('objectIndex')->name('category.objects.update');
    Route::patch('category/{category}/objects/{objectIndex}/toggle-status', [CategoryController::class, 'toggleObjectStatus'])->whereNumber('objectIndex')->name('category.objects.toggle-status');
    Route::delete('category/{category}/objects/{objectIndex}', [CategoryController::class, 'destroyObject'])->whereNumber('objectIndex')->name('category.objects.destroy');
});

// ─── Admin Management ───────────────────────────────────────────────
Route::middleware(['auth', 'verified', 'admin'])->group(function () {
    // Main page
    Route::get('kelolaadmin', [AdminController::class, 'index'])->name('kelolaadmin');

    // CRUD API endpoints
    Route::post('admin', [AdminController::class, 'store'])->name('admin.store');
    Route::put('admin/{admin}', [AdminController::class, 'update'])->name('admin.update');
    Route::delete('admin/{admin}', [AdminController::class, 'destroy'])->name('admin.destroy');
    Route::patch('admin/{admin}/toggle-status', [AdminController::class, 'toggleStatus'])->name('admin.toggle-status');

    // Dynamic dropdown helper
    Route::get('admin/study-programs/{faculty}', [AdminController::class, 'studyProgramsByFaculty'])->name('admin.study-programs');
});

require __DIR__.'/settings.php';
