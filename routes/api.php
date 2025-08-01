<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\CommentController;

// Routes d'authentification (publiques)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/login', [AuthController::class, 'login']);

// Routes protégées
Route::middleware('auth:sanctum')->group(function () {
    // Authentification
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    
    // Articles
    Route::get('/articles', [ArticleController::class, 'index']);
    Route::post('/articles', [ArticleController::class, 'store']);
    Route::get('/articles/{id}', [ArticleController::class, 'show']);
    Route::put('/articles/{id}', [ArticleController::class, 'update']);
    Route::delete('/articles/{id}', [ArticleController::class, 'destroy']);
    
    // Amis
    Route::get('/friends/search', [FriendController::class, 'search']);
    Route::post('/friends/request', [FriendController::class, 'sendRequest']);
    Route::get('/friends/requests', [FriendController::class, 'getRequests']);
    Route::post('/friends/accept/{id}', [FriendController::class, 'acceptRequest']);
    Route::post('/friends/reject/{id}', [FriendController::class, 'rejectRequest']);
    Route::get('/friends', [FriendController::class, 'getFriends']);
    Route::delete('/friends/{friendId}', [FriendController::class, 'removeFriend']);
    Route::post('/friends/block/{friendId}', [FriendController::class, 'blockFriend']);
    Route::post('/friends/unblock/{friendId}', [FriendController::class, 'unblockFriend']);
    
    // Commentaires
    Route::post('/comments', [CommentController::class, 'store']);
    Route::delete('/comments/{id}', [CommentController::class, 'destroy']);
    Route::get('/articles/{articleId}/comments', [CommentController::class, 'getArticleComments']);
});
