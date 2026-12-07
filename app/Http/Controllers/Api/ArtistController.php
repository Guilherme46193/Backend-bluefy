<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArtistRequest;
use App\Http\Resources\ArtistResource;
use App\Models\Artist;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ArtistController extends Controller
{
    public function index(Request $r): AnonymousResourceCollection
    {
        return ArtistResource::collection(Artist::withCount(['albums', 'songs'])->when($r->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$r->search.'%'))->orderBy('name')->paginate(15));
    }

    public function show(Artist $artist): ArtistResource
    {
        return new ArtistResource($artist->load(['albums', 'songs']));
    }

    public function store(ArtistRequest $r): ArtistResource
    {
        return new ArtistResource(Artist::create($r->validated()));
    }

    public function update(ArtistRequest $r, Artist $artist): ArtistResource
    {
        $artist->update($r->validated());

        return new ArtistResource($artist->refresh());
    }

    public function destroy(Artist $artist)
    {
        $artist->delete();

        return response()->json(['message' => 'Artista removido.']);
    }
}
