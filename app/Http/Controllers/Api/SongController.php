<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SongRequest;
use App\Http\Resources\SongResource;
use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SongController extends Controller
{
    public function index(Request $r)
    {
        $term = $r->query('search');

        return SongResource::collection(Song::with(['artist', 'album'])->when($term, fn ($q) => $q->where(fn ($search) => $search->where('title', 'like', "%$term%")->orWhereHas('artist', fn ($a) => $a->where('name', 'like', "%$term%"))->orWhereHas('album', fn ($a) => $a->where('title', 'like', "%$term%"))))->when($r->filled('artist_id'), fn ($q) => $q->where('artist_id', $r->artist_id))->when($r->filled('album_id'), fn ($q) => $q->where('album_id', $r->album_id))->orderBy('title')->paginate(15));
    }

    public function show(Song $song): SongResource
    {
        return new SongResource($song->load(['artist', 'album']));
    }

    public function store(SongRequest $r): SongResource
    {
        $data = $r->safe()->except('audio');
        if ($r->hasFile('audio')) {
            $data['audio_path'] = $r->file('audio')->store('songs', 'public');
        }

        return new SongResource(Song::create($data)->load(['artist', 'album']));
    }

    public function update(SongRequest $r, Song $song): SongResource
    {
        $data = $r->safe()->except('audio');
        if ($r->hasFile('audio')) {
            if ($song->audio_path) {
                Storage::disk('public')->delete($song->audio_path);
            } $data['audio_path'] = $r->file('audio')->store('songs', 'public');
        } $song->update($data);

        return new SongResource($song->refresh()->load(['artist', 'album']));
    }

    public function destroy(Song $song)
    {
        $song->delete();

        return response()->json(['message' => 'Música removida.']);
    }
}
