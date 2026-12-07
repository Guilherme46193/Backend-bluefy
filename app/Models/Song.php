<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Song extends Model
{
    use HasFactory;

    protected $fillable = ['deezer_id', 'artist_id', 'album_id', 'title', 'duration', 'preview_url', 'audio_path', 'cover_url'];

    protected function casts(): array
    {
        return ['duration' => 'integer'];
    }

    protected function durationFormatted(): Attribute
    {
        return Attribute::get(fn () => sprintf('%02d:%02d', intdiv($this->duration, 60), $this->duration % 60));
    }

    public function artist()
    {
        return $this->belongsTo(Artist::class);
    }

    public function album()
    {
        return $this->belongsTo(Album::class);
    }

    public function playlists()
    {
        return $this->belongsToMany(Playlist::class)->withPivot('position')->withTimestamps();
    }
}
