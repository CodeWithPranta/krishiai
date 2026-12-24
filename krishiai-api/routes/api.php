<?php

use App\Http\Controllers\Admin\AiResponseCacheController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ListingCategoryController as AdminListingCategoryController;
use App\Http\Controllers\Admin\MarketplaceListingController as AdminMarketplaceListingController;
use App\Http\Controllers\Admin\MedicineController as AdminMedicineController;
use App\Http\Controllers\Admin\SiteSettingController as AdminSiteSettingController;
use App\Http\Controllers\Admin\StorageCleanupController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\FarmerCropController;
use App\Http\Controllers\FarmerCropExpenseController;
use App\Http\Controllers\FarmerCropSaleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingCategoryController;
use App\Http\Controllers\ListingMessageController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MarketplaceListingController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\MyListingController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PhoneAuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\SiteSettingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public endpoints
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function (): void {
    Route::get('{provider}/redirect', [AuthController::class, 'redirect'])
        ->whereIn('provider', ['google', 'facebook']);
    Route::get('{provider}/callback', [AuthController::class, 'callback'])
        ->whereIn('provider', ['google', 'facebook']);
    Route::post('demo-login', [AuthController::class, 'demoLogin']);
    Route::post('register', [PhoneAuthController::class, 'register']);
    Route::post('login', [PhoneAuthController::class, 'login']);
    Route::post('otp/send', [PhoneAuthController::class, 'sendOtp']);
    Route::post('otp/verify', [PhoneAuthController::class, 'verifyOtp']);
    Route::post('password/forgot', [PasswordResetController::class, 'send']);
    Route::post('password/reset', [PasswordResetController::class, 'reset']);
});

Route::prefix('locations')->group(function (): void {
    Route::get('divisions', [LocationController::class, 'divisions']);
    Route::get('districts', [LocationController::class, 'districts']);
    Route::get('upazilas', [LocationController::class, 'upazilas']);
    Route::get('unions', [LocationController::class, 'unions']);
    Route::get('villages', [LocationController::class, 'villages']);
});

Route::get('home', [HomeController::class, 'index']);
Route::get('site-settings', [SiteSettingController::class, 'index']);
Route::get('listing-categories', [ListingCategoryController::class, 'index']);

Route::get('listings', [MarketplaceListingController::class, 'index']);
Route::get('listings/{listing}', [MarketplaceListingController::class, 'show']);

Route::get('medicines', [MedicineController::class, 'index']);
Route::get('medicines/{medicine}', [MedicineController::class, 'show']);
Route::post('medicines', [AdminMedicineController::class, 'store'])
    ->middleware(['auth:sanctum', 'admin']);

Route::post('chat/send', [ChatController::class, 'send']);

Route::get('push/public-key', [PushSubscriptionController::class, 'publicKey']);

/*
|--------------------------------------------------------------------------
| Authenticated endpoints
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('user', [AuthController::class, 'user']);
    Route::patch('user', [ProfileController::class, 'update']);
    Route::post('user/phone', [ProfileController::class, 'sendPhoneOtp']);
    Route::post('user/phone/verify', [ProfileController::class, 'verifyPhone']);
    Route::delete('user/phone', [ProfileController::class, 'cancelPendingPhone']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('conversations', [ListingMessageController::class, 'index']);
    Route::get('conversations/{conversation}', [ListingMessageController::class, 'show']);
    Route::post('conversations/{conversation}/messages', [ListingMessageController::class, 'store']);
    Route::post('listings/{listing}/conversation', [ListingMessageController::class, 'start']);

    Route::post('listings', [MarketplaceListingController::class, 'store']);
    Route::put('listings/{listing}', [MarketplaceListingController::class, 'update']);
    Route::delete('listings/{listing}', [MarketplaceListingController::class, 'destroy']);

    Route::get('my-listings', [MyListingController::class, 'index']);

    Route::get('my-crops', [FarmerCropController::class, 'index']);
    Route::post('my-crops', [FarmerCropController::class, 'store']);
    Route::get('my-crops/{crop}', [FarmerCropController::class, 'show'])->whereNumber('crop');
    Route::put('my-crops/{crop}', [FarmerCropController::class, 'update'])->whereNumber('crop');
    Route::delete('my-crops/{crop}', [FarmerCropController::class, 'destroy'])->whereNumber('crop');

    Route::post('my-crops/{crop}/expenses', [FarmerCropExpenseController::class, 'store'])->whereNumber('crop');
    Route::put('my-crops/expenses/{expense}', [FarmerCropExpenseController::class, 'update'])->whereNumber('expense');
    Route::delete('my-crops/expenses/{expense}', [FarmerCropExpenseController::class, 'destroy'])->whereNumber('expense');

    Route::post('my-crops/{crop}/sales', [FarmerCropSaleController::class, 'store'])->whereNumber('crop');
    Route::put('my-crops/sales/{sale}', [FarmerCropSaleController::class, 'update'])->whereNumber('sale');
    Route::delete('my-crops/sales/{sale}', [FarmerCropSaleController::class, 'destroy'])->whereNumber('sale');

    Route::get('chat/sessions', [ChatController::class, 'sessions']);
    Route::get('chat/sessions/{id}', [ChatController::class, 'show'])->whereNumber('id');

    Route::post('push/subscriptions', [PushSubscriptionController::class, 'store']);
    Route::delete('push/subscriptions', [PushSubscriptionController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Admin endpoints
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->middleware(['auth:sanctum', 'admin'])
    ->group(function (): void {
        Route::get('stats', DashboardController::class);

        Route::post('medicines/import-csv', [AdminMedicineController::class, 'importCsv']);
        Route::get('medicines', [AdminMedicineController::class, 'index']);
        Route::post('medicines', [AdminMedicineController::class, 'store']);
        Route::put('medicines/{medicine}', [AdminMedicineController::class, 'update']);
        Route::delete('medicines/{medicine}', [AdminMedicineController::class, 'destroy']);

        Route::get('listing-categories', [AdminListingCategoryController::class, 'index']);
        Route::post('listing-categories', [AdminListingCategoryController::class, 'store']);
        Route::put('listing-categories/{listingCategory}', [AdminListingCategoryController::class, 'update']);
        Route::delete('listing-categories/{listingCategory}', [AdminListingCategoryController::class, 'destroy']);

        Route::get('listings', [AdminMarketplaceListingController::class, 'index']);
        Route::patch('listings/{listing}/moderation', [AdminMarketplaceListingController::class, 'moderate']);
        Route::patch('listings/{listing}/toggle-featured', [AdminMarketplaceListingController::class, 'toggleFeatured']);
        Route::delete('listings/{listing}', [AdminMarketplaceListingController::class, 'destroy']);

        Route::get('users', [AdminUserController::class, 'index']);
        Route::patch('users/{user}/verify-seller', [AdminUserController::class, 'verifySeller']);

        Route::get('ai-caches', [AiResponseCacheController::class, 'index']);
        Route::delete('ai-caches/{aiCache}', [AiResponseCacheController::class, 'destroy']);

        Route::get('settings', [AdminSiteSettingController::class, 'index']);
        Route::post('settings', [AdminSiteSettingController::class, 'update']);

        Route::post('cleanup-storage', StorageCleanupController::class);
    });
