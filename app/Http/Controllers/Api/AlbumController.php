<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AlbumRequest;
use App\Http\Resources\AlbumResource;
use App\Models\Album;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AlbumController extends Controller
{
    public function index(Request $r)
    {
        return AlbumResource::collection(Album::with('artist')->withCount('songs')->when($r->filled('search'), fn ($q) => $q->where('title', 'like', '%'.$r->search.'%'))->when($r->filled('artist_id'), fn ($q) => $q->where('artist_id', $r->artist_id))->orderBy('title')->paginate(15));
    }

    public function show(Album $album): AlbumResource
    {
        return new AlbumResource($album->load(['artist', 'songs.artist', 'songs.album']));
    }

    public function store(AlbumRequest $r): AlbumResource
    {
        $data = $r->safe()->except('cover');
        if ($r->hasFile('cover')) {
            $data['cover_path'] = $r->file('cover')->store('albums', 'public');
        }

        return new AlbumResource(Album::create($data)->load('artist'));
    }

    public function update(AlbumRequest $r, Album $album): AlbumResource
    {
        $data = $r->safe()->except('cover');
        if ($r->hasFile('cover')) {
            if ($album->cover_path) {
                Storage::disk('public')->delete($album->cover_path);
            } $data['cover_path'] = $r->file('cover')->store('albums', 'public');
        } $album->update($data);

        return new AlbumResource($album->refresh()->load('artist'));
    }

    public function uploadCover(Request $r, Album $album)
    {
        $r->validate(['cover' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120']);
        if ($album->cover_path) {
            Storage::disk('public')->delete($album->cover_path);
        } $album->update(['cover_path' => $r->file('cover')->store('albums', 'public')]);

        return new AlbumResource($album->refresh()->load('artist'));
    }

    public function destroy(Album $album)
    {
        $album->delete();

        return response()->json(['message' => 'Álbum removido.']);
    }
}
