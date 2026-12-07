<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddPlaylistSongRequest;
use App\Http\Requests\PlaylistRequest;
use App\Http\Resources\PlaylistResource;
use App\Http\Resources\SongResource;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PlaylistController extends Controller
{
    private function owned(string $id): Playlist
    {
        return request()->user()->playlists()->findOrFail($id);
    }

    public function index(Request $r)
    {
        return PlaylistResource::collection($r->user()->playlists()->with('songs.artist', 'songs.album')->withCount('songs')->when($r->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$r->search.'%'))->latest()->paginate(15));
    }

    public function show(string $playlist): PlaylistResource
    {
        return new PlaylistResource($this->owned($playlist)->load(['songs.artist', 'songs.album'])->loadCount('songs'));
    }

    public function store(PlaylistRequest $r): PlaylistResource
    {
        $data = $r->safe()->except('image');
        if ($r->hasFile('image')) {
            $data['image_path'] = $r->file('image')->store('playlists', 'public');
        } $playlist = $r->user()->playlists()->create($data);

        return new PlaylistResource($playlist->load('songs.artist', 'songs.album')->loadCount('songs'));
    }

    public function update(PlaylistRequest $r, string $playlist): PlaylistResource
    {
        $item = $this->owned($playlist);
        $data = $r->safe()->except('image');
        if ($r->hasFile('image')) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            } $data['image_path'] = $r->file('image')->store('playlists', 'public');
        } $item->update($data);

        return new PlaylistResource($item->refresh()->load('songs.artist', 'songs.album')->loadCount('songs'));
    }

    public function destroy(string $playlist)
    {
        $item = $this->owned($playlist);
        $item->songs()->detach();
        $item->delete();

        return response()->json(['message' => 'Playlist removida.']);
    }

    public function songs(string $playlist)
    {
        return SongResource::collection($this->owned($playlist)->songs()->with(['artist', 'album'])->paginate(15));
    }

    public function addSong(AddPlaylistSongRequest $r, string $playlist)
    {
        $list = $this->owned($playlist);
        $data = $r->validated();
        if (! empty($data['song_id'])) {
            $song = Song::findOrFail($data['song_id']);
        } else {
            $artistData = $data['artist'] ?? [];
            $albumData = $data['album'] ?? [];
            $artist = null;
            $album = null;
            if (! empty($artistData['id'])) {
                $artist = Artist::firstOrCreate(['deezer_id' => $artistData['id']], ['name' => $artistData['name'] ?? 'Artista desconhecido']);
            } elseif (! empty($artistData['name'])) {
                $artist = Artist::firstOrCreate(['name' => $artistData['name']]);
            }
            if ($artist && ! empty($albumData['id'])) {
                $album = Album::firstOrCreate(['deezer_id' => $albumData['id']], ['artist_id' => $artist->id, 'title' => $albumData['title'] ?? 'Álbum desconhecido', 'cover_url' => $albumData['cover'] ?? null]);
            }
            $song = Song::updateOrCreate(['deezer_id' => $data['deezer_id']], ['title' => $data['title'], 'duration' => $data['duration'] ?? 0, 'preview_url' => $data['preview'] ?? null, 'artist_id' => $artist?->id, 'album_id' => $album?->id, 'cover_url' => $albumData['cover'] ?? null]);
        }
        $alreadyAttached = $list->songs()->whereKey($song->id)->exists();
        if (! $alreadyAttached) {
            $list->songs()->attach($song->id, ['position' => (int) $list->songs()->count()]);
        }

        return (new SongResource($song->load(['artist', 'album'])))->response()->setStatusCode($alreadyAttached ? 200 : 201);
    }

    public function removeSong(string $playlist, string $song)
    {
        $list = $this->owned($playlist);
        abort_unless($list->songs()->whereKey($song)->exists(), 404);
        $list->songs()->detach($song);

        return response()->json(['message' => 'Música removida da playlist.']);
    }
}
