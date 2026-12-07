<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artists', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('deezer_id')->nullable()->unique();
            $table->string('name')->index();
            $table->text('bio')->nullable();
            $table->string('image_url')->nullable();
            $table->timestamps();
        });
        Schema::create('albums', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('deezer_id')->nullable()->unique();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->string('title')->index();
            $table->string('cover_path')->nullable();
            $table->string('cover_url')->nullable();
            $table->date('release_date')->nullable();
            $table->timestamps();
        });
        Schema::create('songs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('deezer_id')->nullable()->unique();
            $table->foreignId('artist_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('album_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->index();
            $table->unsignedInteger('duration')->default(0);
            $table->string('preview_url')->nullable();
            $table->string('audio_path')->nullable();
            $table->string('cover_url')->nullable();
            $table->timestamps();
        });
        Schema::create('playlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['user_id', 'name']);
        });
        Schema::create('playlist_song', function (Blueprint $table) {
            $table->id();
            $table->foreignId('playlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['playlist_id', 'song_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('playlist_song');
        Schema::dropIfExists('playlists');
        Schema::dropIfExists('songs');
        Schema::dropIfExists('albums');
        Schema::dropIfExists('artists');
    }
};
