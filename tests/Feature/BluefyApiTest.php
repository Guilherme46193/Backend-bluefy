<?php

namespace Tests\Feature;

use App\Mail\WelcomeMail;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BluefyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_login_and_token_protected_user_endpoint(): void
    {
        Mail::fake();
        $this->getJson('/api/user')->assertUnauthorized();
        $this->postJson('/api/register', [
            'name' => 'Ana Blue', 'email' => 'ana@example.com', 'password' => 'bluefy123', 'password_confirmation' => 'bluefy123',
        ])->assertCreated()->assertJsonPath('user.email', 'ana@example.com')->assertJsonPath('user.is_admin', false)->assertJsonMissingPath('user.password')->assertJsonStructure(['token']);
        Mail::assertSent(WelcomeMail::class);

        $login = $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'bluefy123'])->assertOk();
        $token = $login->json('token');
        $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('data.name', 'Ana Blue');
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['token' => hash('sha256', $token)]);
    }

    public function test_playlist_is_private_and_deezer_track_can_be_added_without_duplication(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $owner->id]);
        $this->actingAs($other)->getJson("/api/playlists/{$playlist->id}")->assertNotFound();
        $this->actingAs($other)->patchJson("/api/playlists/{$playlist->id}", ['name' => 'Stolen'])->assertNotFound();
        $this->actingAs($other)->deleteJson("/api/playlists/{$playlist->id}")->assertNotFound();

        $payload = ['deezer_id' => 998877, 'title' => 'Blue song', 'duration' => 187, 'preview' => 'https://cdn.example/preview.mp3', 'artist' => ['id' => 1122, 'name' => 'Blue artist'], 'album' => ['id' => 3344, 'title' => 'Blue album', 'cover' => 'https://cdn.example/cover.jpg']];
        $this->actingAs($owner)->postJson("/api/playlists/{$playlist->id}/songs", $payload)->assertCreated()->assertJsonPath('data.preview', 'https://cdn.example/preview.mp3');
        $this->postJson("/api/playlists/{$playlist->id}/songs", $payload)->assertOk();
        $this->getJson("/api/playlists/{$playlist->id}/songs")->assertOk()->assertJsonCount(1, 'data');
        $this->assertDatabaseHas('songs', ['deezer_id' => 998877, 'title' => 'Blue song']);
        $this->actingAs($owner)->patchJson("/api/playlists/{$playlist->id}", ['name' => 'Updated playlist'])->assertOk()->assertJsonPath('data.name', 'Updated playlist');
        $song = Song::where('deezer_id', 998877)->firstOrFail();
        $this->deleteJson("/api/playlists/{$playlist->id}/songs/{$song->id}")->assertOk();
        $this->deleteJson("/api/playlists/{$playlist->id}")->assertOk();
        $this->assertSoftDeleted('playlists', ['id' => $playlist->id]);
    }

    public function test_catalog_search_validation_upload_and_cors(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user)->postJson('/api/artists', ['name' => '  Blue   Artist  '])->assertCreated()->assertJsonPath('data.name', 'Blue Artist');
        $artist = Artist::firstOrFail();
        $this->actingAs($user)->postJson('/api/albums', ['artist_id' => $artist->id, 'title' => 'Blue album'])->assertCreated();
        $album = Album::firstOrFail();
        $this->actingAs($user)->postJson('/api/songs', ['artist_id' => $artist->id, 'album_id' => $album->id, 'title' => 'Blue song', 'duration' => 125])->assertCreated()->assertJsonPath('data.duration_formatted', '02:05');
        $this->getJson('/api/songs?search=Blue')->assertOk()->assertJsonCount(1, 'data');
        Song::factory(15)->create(['artist_id' => $artist->id, 'album_id' => $album->id]);
        $this->getJson('/api/songs?search=Blue&page=1')->assertOk()->assertJsonPath('meta.per_page', 15)->assertJsonPath('meta.total', 16);
        $this->postJson('/api/playlists', ['name' => ''])->assertUnprocessable()->assertJsonStructure(['message', 'errors']);

        Storage::fake('public');
        $playlist = $this->actingAs($user)->postJson('/api/playlists', ['name' => 'Covers'])->assertCreated()->json('data.id');
        $this->post("/api/playlists/{$playlist}", ['_method' => 'PATCH', 'name' => 'Covers', 'image' => UploadedFile::fake()->image('cover.jpg')])->assertOk();
        Storage::disk('public')->assertExists('playlists');
        $this->post("/api/albums/{$album->id}/cover", ['cover' => UploadedFile::fake()->image('album.jpg')])->assertOk();
        $song = Song::firstOrFail();
        $this->post("/api/songs/{$song->id}", ['_method' => 'PATCH', 'title' => $song->title, 'duration' => $song->duration, 'audio' => UploadedFile::fake()->create('owned-track.mp3', 120, 'audio/mpeg')])->assertOk();

        $this->options('/api/user', [], ['Origin' => 'http://localhost:5173', 'Access-Control-Request-Method' => 'GET', 'Access-Control-Request-Headers' => 'authorization,content-type'])
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }

    public function test_catalog_writes_require_an_administrator(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/artists', ['name' => 'Forbidden artist'])->assertForbidden();

        $user->forceFill(['is_admin' => true])->save();
        $this->postJson('/api/artists', ['name' => 'Allowed artist'])->assertCreated();
    }

    public function test_administrator_can_complete_catalog_crud(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $artist = $this->actingAs($admin)->postJson('/api/artists', ['name' => 'Original artist'])->assertCreated()->json('data.id');
        $this->getJson("/api/artists/{$artist}")->assertOk();
        $this->patchJson("/api/artists/{$artist}", ['name' => 'Updated artist'])->assertOk()->assertJsonPath('data.name', 'Updated artist');

        $album = $this->postJson('/api/albums', ['artist_id' => $artist, 'title' => 'Original album'])->assertCreated()->json('data.id');
        $this->getJson("/api/albums/{$album}")->assertOk();
        $this->putJson("/api/albums/{$album}", ['artist_id' => $artist, 'title' => 'Updated album'])->assertOk()->assertJsonPath('data.title', 'Updated album');

        $song = $this->postJson('/api/songs', ['artist_id' => $artist, 'album_id' => $album, 'title' => 'Original song', 'duration' => 125])->assertCreated()->json('data.id');
        $this->getJson("/api/songs/{$song}")->assertOk();
        $this->patchJson("/api/songs/{$song}", ['title' => 'Updated song'])->assertOk()->assertJsonPath('data.title', 'Updated song');
        $this->deleteJson("/api/songs/{$song}")->assertOk();
        $this->deleteJson("/api/albums/{$album}")->assertOk();
        $this->deleteJson("/api/artists/{$artist}")->assertOk();
    }
}
