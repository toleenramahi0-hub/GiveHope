<?php

use App\Http\Controllers\Api\Admin\AdminAidRequestController;
use App\Http\Controllers\Api\AidRequestController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| GiveHope API routes (all prefixed with /api)
|--------------------------------------------------------------------------
*/

Route::get('/health', fn () => response()->json(['status' => 'ok']));
Route::get('/categories', [CategoryController::class, 'index']);

// ---- Public auth -------------------------------------------------------
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [PasswordResetController::class, 'forgot']);
    Route::post('/reset-password', [PasswordResetController::class, 'reset']);
});

// ---- Any signed-in, active user ----------------------------------------
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [ProfileController::class, 'me']);
    Route::put('/profile', [ProfileController::class, 'update']);

    // ---- Aid requests (beneficiary) ------------------------------------
    Route::middleware('role:beneficiary')->group(function () {
        Route::get('/my/requests', [AidRequestController::class, 'mine']);
        Route::post('/requests', [AidRequestController::class, 'store']);
        Route::put('/requests/{aidRequest}', [AidRequestController::class, 'update']);
        Route::post('/requests/{aidRequest}/cancel', [AidRequestController::class, 'cancel']);
        Route::post('/requests/{aidRequest}/documents', [AidRequestController::class, 'uploadDocuments']);
    });

    // Owner or admin (AidRequestPolicy::view / RequestDocumentPolicy::download).
    Route::get('/requests/{aidRequest}', [AidRequestController::class, 'show']);
    Route::get('/documents/{document}/download', [DocumentController::class, 'download']);

    // ---- Admin only ----------------------------------------------------
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/ping', fn () => response()->json(['status' => 'ok', 'area' => 'admin']));

        Route::get('/requests', [AdminAidRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/{aidRequest}', [AdminAidRequestController::class, 'show'])->name('requests.show');
        Route::post('/requests/{aidRequest}/approve', [AdminAidRequestController::class, 'approve'])->name('requests.approve');
        Route::post('/requests/{aidRequest}/reject', [AdminAidRequestController::class, 'reject'])->name('requests.reject');
        Route::post('/requests/{aidRequest}/request-info', [AdminAidRequestController::class, 'requestInfo'])->name('requests.request-info');
    });
});
