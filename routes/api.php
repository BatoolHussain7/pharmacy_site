<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\PharmacyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::group(['namespace' => 'App\Http\Controllers\API'], function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/loginFace', [AuthController::class, 'loginFace']);
    Route::post('/loginFace2', [AuthController::class, 'loginFace2']);
    Route::post('/saveFace', [AuthController::class, 'saveFace']);
    Route::get('/getDruge', [CompanyController::class, 'getDruge']);

    Route::middleware('auth:sanctum')->group(function () {

        Route::prefix('admin')->group(function () {
            Route::post('/addcompany', [AuthController::class, 'addcompany']);
            Route::post('/addpharmacy', [AuthController::class, 'addpharmacy']);
            Route::post('/updateAdmin', [AuthController::class, 'updateAdmin']);
            Route::post('/getinfobill', [AuthController::class, 'getinfobill']);

            Route::get('/details_pharmacy/{id}', [AuthController::class, 'details_pharmacy']);
            Route::get('/allcompany', [AuthController::class, 'allcompany']);
            Route::get('/allpharmacy', [AuthController::class, 'allpharmacy']);
            Route::get('/details_company/{id}', [AuthController::class, 'details_company']);
            Route::get('/getinfo', [AuthController::class, 'getinfo']);
            Route::get('/allPharmaciesProfit', [AuthController::class, 'allPharmaciesProfit']);
            Route::get('/pharmacyProfit/{pharmacy_id}', [AuthController::class, 'pharmacyProfit']);

            Route::delete('/deletepharmacy/{id}', [AuthController::class, 'deletepharmacy']);
        });
        Route::prefix('company')->group(function () {
            Route::post('/add_drugs', [CompanyController::class, 'add_drugs']);
            Route::post('/updatecompany', [CompanyController::class, 'updatecompany']);

            Route::get('/getinfo', [CompanyController::class, 'getinfo']);
            Route::get('/search_drug', [CompanyController::class, 'searchDrug']);

            Route::delete('/del_drug/{id}', [CompanyController::class, 'del_drug']);
        });
        Route::prefix('pharmacy')->group(function () {
            Route::post('/order_drug', [PharmacyController::class, 'order_drug']);
            Route::post('/sale_drug', [PharmacyController::class, 'sale_drug']);
            Route::post('/sale_drug_array', [PharmacyController::class, 'sale_drug_array']);
            Route::post('/updatecompany', [PharmacyController::class, 'updatecompany']);
            Route::post('/getinfobill', [PharmacyController::class, 'getinfobill']);
            Route::post('/saveFace', [AuthController::class, 'saveFace']);

            Route::get('/getdrugs', [PharmacyController::class, 'getdrugs']);
            Route::get('/getinfo', [PharmacyController::class, 'getinfo']);
            Route::get('/search_drug', [PharmacyController::class, 'searchDrug']);
            Route::get('/notification', [PharmacyController::class, 'notification']);
            Route::get('/notification_read', [PharmacyController::class, 'notification_read']);
            Route::get('/count_notification', [PharmacyController::class, 'count_notification']);

            // Route::delete('/deleteDruge', [CompanyController::class, 'deleteDruge']);
        });
    });
});
