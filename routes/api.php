<?php

use App\Http\Controllers\Api\AlbumController;
use App\Http\Controllers\Api\ArtistController;
use App\Http\Controllers\Api\AudioStreamController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PlaylistController;
use App\Http\Controllers\Api\SongController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/artists', [ArtistController::class, 'index']);
Route::get('/artists/{artist}', [ArtistController::class, 'show']);
Route::get('/albums', [AlbumController::class, 'index']);
Route::get('/albums/{album}', [AlbumController::class, 'show']);
Route::get('/audio/{filename}', [AudioStreamController::class, 'publicFile']);
Route::get('/songs/{song}/audio', [AudioStreamController::class, 'song'])->name('api.songs.audio');
Route::get('/songs', [SongController::class, 'index']);
Route::get('/songs/{song}', [SongController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::middleware('catalog.admin')->group(function () {
        Route::apiResource('artists', ArtistController::class)->except(['index', 'show']);
        Route::apiResource('albums', AlbumController::class)->except(['index', 'show']);
        Route::post('/albums/{album}/cover', [AlbumController::class, 'uploadCover']);
        Route::apiResource('songs', SongController::class)->except(['index', 'show']);
    });

    Route::apiResource('playlists', PlaylistController::class);
    Route::get('/playlists/{playlist}/songs', [PlaylistController::class, 'songs']);
    Route::post('/playlists/{playlist}/songs', [PlaylistController::class, 'addSong']);
    Route::delete('/playlists/{playlist}/songs/{song}', [PlaylistController::class, 'removeSong']);
});
