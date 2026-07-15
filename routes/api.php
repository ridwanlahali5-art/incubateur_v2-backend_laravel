<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\Api\InvestorInterestController; // Import
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// --- Routes Publiques ---
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// --- Routes Protégées (Token Sanctum requis) ---
Route::middleware('auth:sanctum')->group(function () {
    
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // CRUD Projets
    Route::apiResource('projects', ProjectController::class);

    /* |--------------------------------------------------------------------------
     | 🤝 SYSTÈME DE MISE EN RELATION
     |--------------------------------------------------------------------------
     */
    // Route pour qu'un investisseur manifeste son intérêt
    Route::post('/projects/{project}/interest', [InvestorInterestController::class, 'expressInterest']);
    
    // Route pour qu'un porteur consulte ses demandes reçues
    Route::get('/porteur/interests', [InvestorInterestController::class, 'listIncomingRequests']);
    
    // Route pour qu'un porteur accepte/refuse une mise en relation
    Route::patch('/interests/{interest}/respond', [InvestorInterestController::class, 'respondToRequest']);

    /* |--------------------------------------------------------------------------
     | 🔐 ESPACE ADMIN
     |--------------------------------------------------------------------------
     */
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboardStats']);
        Route::get('/projects/pending', [AdminController::class, 'pendingProjects']);
        Route::patch('/projects/{project}/moderate', [AdminController::class, 'moderateProject']);
        Route::patch('/users/{user}/moderate', [AdminController::class, 'moderateUser']);
    });
    
});