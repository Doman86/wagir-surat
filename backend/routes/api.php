<?php

use App\Http\Controllers\Api\ArsipController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DokumenController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\MasterController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SuratKeluarController;
use App\Http\Controllers\Api\SuratMasukController;
use App\Http\Controllers\Api\TugasController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/profil', [AuthController::class, 'updateProfile']);
    Route::post('/device-tokens', [AuthController::class, 'registerDeviceToken']);
    Route::delete('/device-tokens', [AuthController::class, 'removeDeviceToken']);

    Route::get('/dashboard', DashboardController::class);

    Route::get('/surat-masuk', [SuratMasukController::class, 'index']);
    Route::post('/surat-masuk', [SuratMasukController::class, 'store']);
    Route::get('/surat-masuk/{surat}', [SuratMasukController::class, 'show']);
    Route::put('/surat-masuk/{surat}', [SuratMasukController::class, 'update']);
    Route::delete('/surat-masuk/{surat}', [SuratMasukController::class, 'destroy']);
    Route::post('/surat-masuk/{surat}/baca', [SuratMasukController::class, 'baca']);
    Route::post('/surat-masuk/{surat}/teruskan-camat', [SuratMasukController::class, 'teruskanCamat']);
    Route::post('/surat-masuk/{surat}/disposisi-camat', [SuratMasukController::class, 'disposisiCamat']);
    Route::post('/surat-masuk/{surat}/disposisi-sekcam', [SuratMasukController::class, 'disposisiSekcam']);
    Route::post('/surat-masuk/{surat}/pengingat', [SuratMasukController::class, 'pengingat']);
    Route::post('/surat-masuk/{surat}/dokumen', [SuratMasukController::class, 'unggahDokumen']);
    Route::get('/surat-masuk/{surat}/disposisi-pdf', [SuratMasukController::class, 'pdfDisposisi']);

    Route::get('/tugas', [TugasController::class, 'index']);
    Route::get('/tugas/{tugas}', [TugasController::class, 'show']);
    Route::post('/tugas/{tugas}/konfirmasi', [TugasController::class, 'konfirmasi']);
    Route::post('/tugas/{tugas}/mulai', [TugasController::class, 'mulai']);
    Route::post('/tugas/{tugas}/selesai', [TugasController::class, 'selesai']);
    Route::post('/tugas/{tugas}/kembalikan', [TugasController::class, 'kembalikan']);

    Route::get('/surat-keluar', [SuratKeluarController::class, 'index']);
    Route::get('/surat-keluar/nomor-berikutnya', [SuratKeluarController::class, 'nextNumber']);
    Route::get('/surat-keluar/rekap', [SuratKeluarController::class, 'rekap']);
    Route::get('/surat-keluar/export/{format}', [SuratKeluarController::class, 'export']);
    Route::post('/surat-keluar', [SuratKeluarController::class, 'store']);
    Route::get('/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'show']);
    Route::put('/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'update']);
    Route::delete('/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'destroy']);

    Route::get('/arsip', [ArsipController::class, 'index']);
    Route::get('/arsip/zip', [ArsipController::class, 'unduhZip']);

    Route::get('/laporan', [LaporanController::class, 'index']);
    Route::get('/laporan/export/{format}', [LaporanController::class, 'export']);

    Route::get('/notifikasi', [NotificationController::class, 'index']);
    Route::post('/notifikasi/{notifikasi}/baca', [NotificationController::class, 'read']);
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll']);

    Route::get('/dokumen/{dokumen}/unduh', [DokumenController::class, 'unduh'])->name('dokumen.unduh');
    Route::post('/dokumen/{dokumen}/ocr', [DokumenController::class, 'ocr']);
    Route::delete('/dokumen/{dokumen}', [DokumenController::class, 'destroy']);

    Route::get('/master/data', [MasterController::class, 'index']);
    Route::post('/master/jabatan', [MasterController::class, 'storeJabatan']);
    Route::put('/master/jabatan/{jabatan}', [MasterController::class, 'updateJabatan']);
    Route::delete('/master/jabatan/{jabatan}', [MasterController::class, 'destroyJabatan']);
    Route::post('/master/bagian', [MasterController::class, 'storeBagian']);
    Route::put('/master/bagian/{bagian}', [MasterController::class, 'updateBagian']);
    Route::delete('/master/bagian/{bagian}', [MasterController::class, 'destroyBagian']);

    Route::get('/settings', [SettingController::class, 'index']);
    Route::put('/settings', [SettingController::class, 'update']);

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
});
