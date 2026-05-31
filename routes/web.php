<?php

use App\Http\Controllers\Api\CreativeController;
use App\Http\Controllers\Api\TenantController;
use App\Http\Middleware\ApiTokenMiddleware;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::redirect('home', '/')->name('home');

Route::get('/health', function () {
    return response()->json(['status' => 'ok', 'timestamp' => now()->toIso8601String()]);
})->name('health');

// Public API Endpoints with optional token auth
Route::prefix('api/creative')->middleware(ApiTokenMiddleware::class)->group(function () {
    Route::post('generate', [CreativeController::class, 'generateImage']);
    Route::post('batch', [CreativeController::class, 'batchGenerate']);
    Route::post('marketing/generate', [CreativeController::class, 'generateMarketingAsset']);
    Route::post('branding/generate', [CreativeController::class, 'generateBranding']);
    Route::post('product/generate', [CreativeController::class, 'generateProduct']);
    Route::post('content/generate', [CreativeController::class, 'generateContent']);
    Route::post('storytelling/generate', [CreativeController::class, 'generateStorytelling']);
    Route::post('realestate/generate', [CreativeController::class, 'generateRealEstate']);
    Route::post('fashion/generate', [CreativeController::class, 'generateFashion']);
    Route::post('edit', [CreativeController::class, 'editImage']);
    Route::post('edit/direct', [CreativeController::class, 'editImageDirect']);
    Route::post('classify', [CreativeController::class, 'classifyCreative']);
    Route::post('crm/assets', [CreativeController::class, 'crmAssets']);
    Route::post('remix/process', [CreativeController::class, 'remixPipeline']);
});

// Tenant Endpoints
Route::prefix('api')->middleware(ApiTokenMiddleware::class)->group(function () {
    Route::get('tenants/{tenantId?}', [TenantController::class, 'index']);
    Route::post('tenants', [TenantController::class, 'store']);
});

// Creative Studio UI (publicly accessible)
Route::get('/creative/studio', function () {
    return view('pages.creative.studio');
})->name('creative.studio');
