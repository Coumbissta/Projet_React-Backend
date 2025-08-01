<?php

use Illuminate\Support\Facades\Route;

// Rediriger toutes les routes web vers l'application React
Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');

// Route par défaut pour l'API
Route::get('/', function () {
    return response()->json([
        'message' => 'Blog Personnel API',
        'version' => '1.0.0',
        'endpoints' => [
            'auth' => '/api/register, /api/login, /api/verify-otp',
            'articles' => '/api/articles',
            'friends' => '/api/friends',
            'comments' => '/api/comments'
        ]
    ]);
});
