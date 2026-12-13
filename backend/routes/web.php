<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'aplikasi' => config('app.name'),
        'instansi' => 'Kantor Kecamatan Wagir, Kabupaten Malang',
        'api' => url('/api'),
        'status' => 'aktif',
    ]);
});
