<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\{
    AuthController, DashboardController, UserController, RoleController, RegionController,
    MarketController, CropCategoryController, CropController, SeasonController,
    FarmerController, FarmController, ProductionRecordController, InventoryRecordController,
    MarketPriceController, SalesRecordController, DemandRecordController, ConsumerProfileController,
    ConsumerSurveyController, WeatherRecordController, ForecastController, RecommendationController,
    NotificationController, DataSourceController, DataQualityController, ReportController,
    SystemSettingController, AuditLogController
};

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Public reference data for registration/forms
Route::get('/public/regions', [RegionController::class, 'index']);
Route::get('/public/crops', [CropController::class, 'index']);
Route::get('/public/markets', [MarketController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Admin
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('users', UserController::class);
        Route::apiResource('roles', RoleController::class)->only(['index','show']);
        Route::get('audit-logs', [AuditLogController::class, 'index']);
        Route::get('system-settings', [SystemSettingController::class, 'index']);
        Route::put('system-settings', [SystemSettingController::class, 'bulkUpdate']);
    });

    // Reference data (read for all authenticated, write for admin/authority)
    Route::get('regions', [RegionController::class, 'index']);
    Route::get('regions/{region}', [RegionController::class, 'show']);
    Route::get('markets', [MarketController::class, 'index']);
    Route::get('markets/{market}', [MarketController::class, 'show']);
    Route::get('crop-categories', [CropCategoryController::class, 'index']);
    Route::get('crops', [CropController::class, 'index']);
    Route::get('crops/{crop}', [CropController::class, 'show']);
    Route::get('seasons', [SeasonController::class, 'index']);
    Route::get('seasons/{season}', [SeasonController::class, 'show']);

    Route::middleware('role:admin,authority')->group(function () {
        Route::post('regions', [RegionController::class, 'store']);
        Route::put('regions/{region}', [RegionController::class, 'update']);
        Route::delete('regions/{region}', [RegionController::class, 'destroy']);
        Route::post('markets', [MarketController::class, 'store']);
        Route::put('markets/{market}', [MarketController::class, 'update']);
        Route::delete('markets/{market}', [MarketController::class, 'destroy']);
        Route::post('crop-categories', [CropCategoryController::class, 'store']);
        Route::put('crop-categories/{cropCategory}', [CropCategoryController::class, 'update']);
        Route::delete('crop-categories/{cropCategory}', [CropCategoryController::class, 'destroy']);
        Route::post('crops', [CropController::class, 'store']);
        Route::put('crops/{crop}', [CropController::class, 'update']);
        Route::delete('crops/{crop}', [CropController::class, 'destroy']);
        Route::post('seasons', [SeasonController::class, 'store']);
        Route::put('seasons/{season}', [SeasonController::class, 'update']);
        Route::delete('seasons/{season}', [SeasonController::class, 'destroy']);
        Route::apiResource('data-sources', DataSourceController::class);
        Route::get('data-quality', [DataQualityController::class, 'index']);
        Route::post('data-quality/evaluate', [DataQualityController::class, 'evaluate']);
    });

    // Farmers & farms
    Route::apiResource('farmers', FarmerController::class);
    Route::apiResource('farms', FarmController::class);

    // Production / inventory
    Route::apiResource('production-records', ProductionRecordController::class);
    Route::apiResource('inventory-records', InventoryRecordController::class);

    // Prices / sales / demand
    Route::apiResource('market-prices', MarketPriceController::class);
    Route::get('market-prices-analytics/compare', [MarketPriceController::class, 'compare']);
    Route::apiResource('sales-records', SalesRecordController::class);
    Route::apiResource('demand-records', DemandRecordController::class);
    Route::get('supply-demand/analysis', [DemandRecordController::class, 'analysis']);

    // Consumers & surveys
    Route::apiResource('consumer-profiles', ConsumerProfileController::class);
    Route::apiResource('surveys', ConsumerSurveyController::class);
    Route::post('surveys/{survey}/responses', [ConsumerSurveyController::class, 'submitResponses']);
    Route::get('surveys/{survey}/results', [ConsumerSurveyController::class, 'results']);

    // Weather
    Route::apiResource('weather-records', WeatherRecordController::class);

    // Forecasting
    Route::get('forecasts', [ForecastController::class, 'index']);
    Route::post('forecasts', [ForecastController::class, 'store']);
    Route::get('forecasts/{forecast}', [ForecastController::class, 'show']);
    Route::delete('forecasts/{forecast}', [ForecastController::class, 'destroy']);
    Route::post('forecasts/{forecast}/run', [ForecastController::class, 'run']);

    // Recommendations & notifications
    Route::get('recommendations', [RecommendationController::class, 'index']);
    Route::post('recommendations/generate', [RecommendationController::class, 'generate']);
    Route::patch('recommendations/{recommendation}/status', [RecommendationController::class, 'updateStatus']);
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);

    // Reports
    Route::get('reports/production', [ReportController::class, 'production']);
    Route::get('reports/prices', [ReportController::class, 'prices']);
    Route::get('reports/supply-demand', [ReportController::class, 'supplyDemand']);
    Route::get('reports/forecast', [ReportController::class, 'forecast']);
    Route::get('reports/consumers', [ReportController::class, 'consumers']);
    Route::get('reports/data-quality', [ReportController::class, 'dataQuality']);
    Route::get('reports/markets', [ReportController::class, 'markets']);
    Route::get('reports/regions-comparison', [ReportController::class, 'regionsComparison']);
});
