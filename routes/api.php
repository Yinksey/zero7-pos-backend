<?php


use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['message' => 'Upload Service']);
});


Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

// Route::middleware(['verify.signature', 'throttle:upload-service'])->group(function () {
Route::middleware(['throttle:upload-service', 'validate.auth.token'])->group(function () {
    Route::post('/upload', [\App\Http\Controllers\UploadController::class, 'store']);
    // Route::delete('/upload', [\App\Http\Controllers\UploadController::class, 'delete'])->middleware('verify.signature');
    Route::delete('/upload', [\App\Http\Controllers\UploadController::class, 'delete']);
});

Route::get('/upload-limits', function () {
    return [
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'memory_limit' => ini_get('memory_limit'),
    ];
});

