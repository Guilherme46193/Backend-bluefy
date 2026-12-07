<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Artist extends Model
{
    use HasFactory;

    protected $fillable = ['deezer_id', 'name', 'bio', 'image_url'];

    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value) => trim(preg_replace('/\s+/', ' ', $value)));
    }

    public function albums()
    {
        return $this->hasMany(Album::class);
    }

    public function songs()
    {
        return $this->hasMany(Song::class);
    }
}
