<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register'])->middleware('throttle:3,1');
Route::post('resend-verification', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1');
Route::get('email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['signed', 'throttle:10,1'])->name('verification.verify');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:4,1');
Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:3,1');

Route::middleware(['auth:sanctum'])->group(function () {

    Route::get('users/my-profile', [UserController::class, 'myProfile']);
    Route::put('users/my-profile', [UserController::class, 'updateProfile']);
    Route::post('users/logout', [UserController::class, 'logout']);
    
    // Tenants list & creation routes
    Route::get('tenants', [TenantController::class, 'index']);
    Route::post('tenants', [TenantController::class, 'store']);

    /*
     * Tenant Management Routes (tenant aware).
     * For these routes, SetTenantFromHeader will set tenant id from route instead of header
     */
    Route::middleware(['tenant.header'])->group(function () {
        Route::put('tenants/{id}', [TenantController::class, 'update']);
        Route::delete('tenants/{id}', [TenantController::class, 'destroy']);
        
        // Role management routes
        Route::get('roles/permissions', [RoleController::class, 'permissions']);
        Route::get('roles', [RoleController::class, 'index']);
        Route::get('roles/{id}', [RoleController::class, 'show']);
        Route::post('roles', [RoleController::class, 'store']);
        Route::put('roles/{id}', [RoleController::class, 'update']);
        Route::delete('roles/{id}', [RoleController::class, 'destroy']);

        // Multi-tenant user management routes
        Route::get('users', [UserController::class, 'index']);
        Route::post('users/exists', [UserController::class, 'exists']);
        Route::post('users/delegate', [UserController::class, 'delegateAccess']);
        Route::post('users/create-delegate', [UserController::class, 'createDelegateAccess']);
        Route::put('users/update-role/{id}', [UserController::class, 'updateRole']);
        Route::delete('users/revoke/{id}', [UserController::class, 'revokeAccess']);
    });
});
