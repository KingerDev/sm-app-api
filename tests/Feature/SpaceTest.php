<?php

namespace Tests\Feature;

use App\Models\Moment;
use App\Models\Photo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Testovací účet pre obchody žije vo vlastnom priestore. Tieto testy strážia
 * to jediné, na čom záleží: že sa z neho nedá dostať k našim dátam.
 */
class SpaceTest extends TestCase
{
    use RefreshDatabase;

    private User $my;

    private User $cudzi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['filesystems.media' => 'public']);

        $this->my = User::factory()->create(['name' => 'M', 'username' => 'm']);
        $this->cudzi = User::factory()->create(['name' => 'M', 'username' => 'demo', 'space_id' => 2]);
    }

    /** Náš moment s fotkou, komentárom, poznámkou a ďalšími vecami. */
    private function nasObsah(): array
    {
        $this->actingAs($this->my);

        $slug = $this->postJson('/api/v1/moments', [
            'title' => 'Tajný výlet', 'place' => 'Viedeň', 'date_start' => '2026-06-01',
        ])->assertCreated()->json('slug');

        $momentId = Moment::where('slug', $slug)->value('id');

        $photoId = $this->post('/api/v1/photos', [
            'type' => 'moment', 'id' => $momentId,
            'files' => [UploadedFile::fake()->image('a.jpg', 800, 600)],
        ], ['Accept' => 'application/json'])->assertSuccessful()->json('0.id') ?? Photo::value('id');

        $this->postJson("/api/v1/photos/{$photoId}/comments", ['text' => 'len pre nás'])->assertSuccessful();
        $commentId = $this->postJson("/api/v1/moments/{$slug}/comments", ['text' => 'naša odpoveď'])->json('id');
        $noteId = $this->postJson('/api/v1/notes', ['text' => 'naša chvíľka', 'date' => '2026-06-02'])
            ->assertSuccessful()->json('id');
        $voiceId = $this->post("/api/v1/moments/{$slug}/voices", [
            'audio' => new UploadedFile(base_path('tests/fixtures/hlas-iphone.m4a'), 'h.m4a', 'audio/mp4', null, true),
            'audio_duration' => 1,
        ], ['Accept' => 'application/json'])->assertCreated()->json('id');
        $this->patchJson('/api/v1/settings', ['key' => 'together_since', 'value' => '2024-12-01'])->assertOk();
        $this->postJson('/api/v1/bucket/categories', ['name' => 'Naše plány', 'icon' => '♡'])->assertSuccessful();
        $eventId = $this->postJson('/api/v1/events', [
            'title' => 'Náš plán', 'date' => '2027-01-05', 'kind' => 'plan',
        ])->assertCreated()->json('id');
        $this->postJson('/api/v1/magazines', [
            'title' => 'Náš časopis', 'pages' => [['id' => 'a', 'kind' => 'cover', 'title' => 'My']],
        ])->assertCreated();
        $this->post('/api/v1/wrapped/year/2026/magazine', [
            'file' => UploadedFile::fake()->createWithContent('rok.pdf', "%PDF-1.4\n%%EOF"),
        ], ['Accept' => 'application/json'])->assertCreated();

        return compact('slug', 'momentId', 'photoId', 'noteId', 'eventId', 'commentId', 'voiceId');
    }

    public function test_cudzi_ucet_nevidi_nic_z_nasho(): void
    {
        $this->nasObsah();
        $this->actingAs($this->cudzi);

        foreach (['moments', 'notes', 'collages', 'magazines', 'gifts', 'capsules', 'countries', 'wishlist', 'wrapped'] as $zdroj) {
            $this->getJson("/api/v1/{$zdroj}")->assertOk()->assertJsonCount(0);
        }

        $this->getJson('/api/v1/bucket')->assertOk()->assertDontSee('Naše plány');
        $this->getJson('/api/v1/events')->assertOk()->assertDontSee('výročie');
        $this->getJson('/api/v1/settings')->assertOk()->assertJsonMissingPath('together_since')->assertJsonMissingPath('year_magazine_2026');
        $this->getJson('/api/v1/wrapped/year/2026/magazine')->assertOk()->assertJsonPath('url', null);
        $this->getJson('/api/v1/stats')->assertOk()
            ->assertJsonPath('photos', 0)->assertJsonPath('together_since', null);
    }

    public function test_cudzi_ucet_sa_k_nasmu_nedostane_ani_cez_id(): void
    {
        $nase = $this->nasObsah();
        $this->actingAs($this->cudzi);

        $this->getJson("/api/v1/moments/{$nase['slug']}")->assertNotFound();
        $this->patchJson("/api/v1/moments/{$nase['slug']}", ['title' => 'x'])->assertNotFound();
        $this->deleteJson("/api/v1/moments/{$nase['slug']}")->assertNotFound();
        $this->deleteJson("/api/v1/photos/{$nase['photoId']}")->assertNotFound();
        $this->patchJson("/api/v1/photos/{$nase['photoId']}/pin")->assertNotFound();
        $this->postJson("/api/v1/photos/{$nase['photoId']}/comments", ['text' => 'x'])->assertNotFound();
        $this->postJson("/api/v1/photos/{$nase['photoId']}/reaction", ['emoji' => '❤️'])->assertNotFound();
        $this->deleteJson("/api/v1/photos/{$nase['photoId']}/reaction")->assertNotFound();
        $this->postJson("/api/v1/moments/{$nase['slug']}/comments", ['text' => 'x'])->assertNotFound();
        $this->postJson("/api/v1/notes/{$nase['noteId']}/comments", ['text' => 'x'])->assertNotFound();
        $this->deleteJson("/api/v1/comments/{$nase['commentId']}")->assertNotFound();
        $this->deleteJson("/api/v1/voices/{$nase['voiceId']}")->assertNotFound();
        $this->post("/api/v1/moments/{$nase['slug']}/voices", [], ['Accept' => 'application/json'])->assertNotFound();
        $this->postJson("/api/v1/moments/{$nase['slug']}/reaction", ['emoji' => '❤️'])->assertNotFound();
        $this->deleteJson("/api/v1/moments/{$nase['slug']}/reaction")->assertNotFound();
        $this->postJson("/api/v1/notes/{$nase['noteId']}/reaction", ['emoji' => '❤️'])->assertNotFound();
        $this->deleteJson("/api/v1/notes/{$nase['noteId']}/reaction")->assertNotFound();
        $this->deleteJson("/api/v1/notes/{$nase['noteId']}")->assertNotFound();
        $this->postJson("/api/v1/notes/{$nase['noteId']}/restore")->assertNotFound();
        $this->patchJson("/api/v1/events/{$nase['eventId']}", ['title' => 'x', 'date' => '2027-01-05', 'kind' => 'plan'])
            ->assertNotFound();
        $this->deleteJson("/api/v1/events/{$nase['eventId']}")->assertNotFound();

        // Nahrať fotku do nášho momentu sa tiež nesmie dať
        $this->post('/api/v1/photos', [
            'type' => 'moment', 'id' => $nase['momentId'],
            'files' => [UploadedFile::fake()->image('b.jpg', 400, 300)],
        ], ['Accept' => 'application/json'])->assertNotFound();

        $this->actingAs($this->my);
        $this->getJson("/api/v1/moments/{$nase['slug']}")->assertOk()->assertJsonCount(1, 'photos')->assertJsonCount(1, 'voices');
        $this->getJson('/api/v1/notes')->assertOk()->assertJsonCount(1);
    }

    public function test_kazdy_priestor_ma_vlastne_nazvy_a_nastavenia(): void
    {
        $nase = $this->nasObsah();
        $this->actingAs($this->cudzi);

        // Rovnaký názov dostane rovnaký slug — keby sa čísloval naprieč
        // priestormi, prezradil by, že taký moment už niekto má.
        $this->postJson('/api/v1/moments', [
            'title' => 'Tajný výlet', 'place' => 'Praha', 'date_start' => '2026-07-01',
        ])->assertCreated()->assertJsonPath('slug', $nase['slug']);

        $this->patchJson('/api/v1/settings', ['key' => 'together_since', 'value' => '2020-01-01'])->assertOk();
        $this->getJson('/api/v1/moments')->assertOk()->assertJsonCount(1)->assertJsonPath('0.place', 'Praha');

        $this->actingAs($this->my);
        $this->getJson('/api/v1/settings')->assertOk()->assertJsonPath('together_since', '2024-12-01');
        $this->getJson('/api/v1/moments')->assertOk()->assertJsonCount(1)->assertJsonPath('0.place', 'Viedeň');
    }

    public function test_darcek_nejde_cudziemu_ani_s_cudzou_kolazou(): void
    {
        // V našom priestore sme dvaja, cudzí je sám — darček nemá komu poslať
        User::factory()->create(['name' => 'S', 'username' => 's']);

        $this->actingAs($this->my);
        $collageId = $this->post('/api/v1/collages', [
            'image' => UploadedFile::fake()->image('k.jpg', 600, 800), 'title' => 'Naša', 'format' => 'square',
            'layout' => 'grid', 'photos_count' => 2, 'source_type' => 'photos',
        ], ['Accept' => 'application/json'])->assertSuccessful()->json('id');

        $this->actingAs($this->cudzi);
        $this->postJson('/api/v1/gifts', ['collage_id' => $collageId])->assertStatus(422);

        User::factory()->create(['name' => 'S', 'username' => 'demo-s', 'space_id' => 2]);
        $this->postJson('/api/v1/gifts', ['collage_id' => $collageId])->assertNotFound();
    }

    public function test_prikaz_zalozi_testovaci_ucet_s_vlastnymi_datami(): void
    {
        $this->nasObsah();

        $this->artisan('demo:account', ['username' => 'recenzent', '--password' => 'Heslo12345'])->assertSuccessful();

        $demo = User::where('username', 'recenzent')->firstOrFail();
        $this->assertNotSame(1, (int) $demo->space_id);

        $this->postJson('/api/v1/auth/token', ['username' => 'recenzent', 'password' => 'Heslo12345'])->assertOk();

        $this->actingAs($demo);
        $this->getJson('/api/v1/moments')->assertOk()->assertJsonCount(4)->assertDontSee('Tajný výlet');
        $this->getJson('/api/v1/notes')->assertOk()->assertJsonCount(5);

        // Vymyslené dáta musia prejsť každým zoznamom, ktorý appka pri štarte ťahá
        foreach (['stats', 'settings', 'bucket', 'countries', 'wishlist', 'events', 'capsules', 'collages', 'magazines', 'gifts', 'wrapped'] as $zdroj) {
            $this->getJson("/api/v1/{$zdroj}")->assertOk();
        }
        $this->getJson('/api/v1/countries')->assertJsonCount(3)->assertJsonPath('0.cities.0.name', 'Bratislava');

        // Naše dáta príkaz nechal na pokoji
        $this->actingAs($this->my);
        $this->getJson('/api/v1/moments')->assertOk()->assertJsonCount(1)->assertJsonPath('0.title', 'Tajný výlet');

        // Druhýkrát to isté meno nezaloží
        $this->artisan('demo:account', ['username' => 'recenzent'])->assertFailed();
    }
}
