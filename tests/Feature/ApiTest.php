<?php

namespace Tests\Feature;

use App\Models\Capsule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function actingUser(): User
    {
        return User::factory()->create(['name' => 'M', 'email' => 'm@sm.app']);
    }

    public function test_api_requires_auth(): void
    {
        $this->getJson('/api/v1/stats')->assertUnauthorized();
        $this->getJson('/api/v1/moments')->assertUnauthorized();
    }

    public function test_login_and_stats(): void
    {
        $user = User::factory()->create(['password' => 'tajneheslo']);

        $this->postJson('/api/v1/auth/login', [
            'email'    => $user->email,
            'password' => 'tajneheslo',
        ])->assertOk();

        $this->getJson('/api/v1/stats')->assertOk()->assertJsonStructure([
            'days_together', 'photos', 'countries', 'cities', 'bucket_done', 'bucket_total',
        ]);
    }

    public function test_login_by_username_ignores_case_and_still_accepts_email(): void
    {
        User::factory()->create(['username' => 'sandrika', 'email' => 's@sm.app', 'password' => 'tajneheslo']);

        $this->postJson('/api/v1/auth/token', ['username' => ' Sandrika ', 'password' => 'tajneheslo'])
            ->assertOk()->assertJsonPath('user.username', 'sandrika')->assertJsonStructure(['token']);

        // Staršia inštalácia appky posiela pole `email` — nesmie prestať fungovať.
        $this->postJson('/api/v1/auth/token', ['email' => 's@sm.app', 'password' => 'tajneheslo'])->assertOk();
        // A kto si pamätá e-mail, napíše ho pokojne aj do poľa pre meno.
        $this->postJson('/api/v1/auth/token', ['username' => 's@sm.app', 'password' => 'tajneheslo'])->assertOk();

        $this->postJson('/api/v1/auth/token', ['username' => 'sandrika', 'password' => 'zle'])
            ->assertStatus(422)->assertJsonValidationErrors(['username', 'email']);
    }

    public function test_account_change_needs_current_password(): void
    {
        $user = User::factory()->create(['username' => 'm', 'password' => 'tajneheslo']);
        User::factory()->create(['username' => 'sandrika']);
        $this->actingAs($user);

        $this->patchJson('/api/v1/auth/account', ['username' => 'martin', 'current_password' => 'zle'])
            ->assertStatus(422)->assertJsonValidationErrors('current_password');
        $this->patchJson('/api/v1/auth/account', ['username' => 'Sandrika', 'current_password' => 'tajneheslo'])
            ->assertStatus(422)->assertJsonValidationErrors('username');
        $this->patchJson('/api/v1/auth/account', ['username' => 'má medzeru', 'current_password' => 'tajneheslo'])
            ->assertStatus(422)->assertJsonValidationErrors('username');
        $this->assertSame('m', $user->fresh()->username);

        $this->patchJson('/api/v1/auth/account', [
            'username' => 'Martin', 'password' => 'noveheslo1', 'current_password' => 'tajneheslo',
        ])->assertOk()->assertJsonPath('username', 'martin');

        $this->postJson('/api/v1/auth/token', ['username' => 'martin', 'password' => 'noveheslo1'])->assertOk();
        $this->postJson('/api/v1/auth/token', ['username' => 'martin', 'password' => 'tajneheslo'])->assertStatus(422);
    }

    public function test_note_can_hold_a_video_with_poster(): void
    {
        Storage::fake('public');
        $this->actingAs($this->actingUser());

        $note = $this->postJson('/api/v1/notes', [
            'text'   => 'Hráme UNO',
            'video'  => UploadedFile::fake()->create('klip.mp4', 800, 'video/mp4'),
            'poster' => UploadedFile::fake()->image('poster.jpg', 800, 600),
        ])->assertCreated()->json();

        $this->assertTrue($note['is_video']);
        $this->assertNotNull($note['photo_url']);      // samotné video
        $this->assertNotNull($note['photo_thumb_url']); // poster

        // Fotka po videu prepne druh späť
        $this->postJson("/api/v1/notes/{$note['id']}", [
            'text' => 'Hráme UNO',
            'file' => UploadedFile::fake()->image('foto.jpg', 800, 600),
        ])->assertOk()->assertJsonFragment(['is_video' => false]);
    }

    public function test_bucket_category_can_be_renamed_and_reiconed(): void
    {
        $this->actingAs($this->actingUser());

        $cat = $this->postJson('/api/v1/bucket/categories', ['name' => 'Cestovanie', 'icon' => '✈'])
            ->assertCreated()
            ->json();

        $this->patchJson("/api/v1/bucket/categories/{$cat['id']}", ['name' => 'Výlety', 'icon' => '🏔'])
            ->assertOk()
            ->assertJsonFragment(['name' => 'Výlety', 'icon' => '🏔']);

        // Slug ostáva rovnaký, inak by sa stratila väzba na položky.
        $this->getJson('/api/v1/bucket')->assertJsonFragment(['id' => $cat['id'], 'name' => 'Výlety']);
    }

    public function test_deleted_note_can_be_restored_with_its_photo(): void
    {
        $this->actingAs($this->actingUser());

        $created = $this->postJson('/api/v1/notes', ['text' => 'Zmokli sme', 'who' => 'M'])
            ->assertCreated()
            ->json();

        $id = $created['id'];

        $this->deleteJson("/api/v1/notes/{$id}")->assertNoContent();
        $this->getJson('/api/v1/notes')->assertJsonMissing(['text' => 'Zmokli sme']);

        $this->postJson("/api/v1/notes/{$id}/restore")->assertOk();
        $this->getJson('/api/v1/notes')->assertJsonFragment(['text' => 'Zmokli sme']);
    }

    public function test_client_errors_are_logged_and_require_auth(): void
    {
        // Bez prihlásenia sa hlásenie neprijme — endpoint nesmie byť otvorený svetu.
        $this->postJson('/api/v1/client-errors', ['message' => 'x'])->assertUnauthorized();

        Log::shouldReceive('channel')->with('client')->once()->andReturnSelf();
        Log::shouldReceive('error')->once();

        $this->actingAs($this->actingUser());

        $this->postJson('/api/v1/client-errors', [
            'message'  => 'Cannot read property of undefined',
            'stack'    => 'at Wrapped (app/wrapped.tsx:1)',
            'fatal'    => true,
            'platform' => 'android',
        ])->assertNoContent();
    }

    public function test_moment_crud_generates_slug_and_slovak_dates(): void
    {
        $this->actingAs($this->actingUser());

        $res = $this->postJson('/api/v1/moments', [
            'title'      => 'Víkend vo Viedni',
            'place'      => 'Viedeň · Rakúsko',
            'date_start' => '2026-04-12',
            'date_end'   => '2026-04-14',
            'who'        => 'S',
        ])->assertCreated();

        $slug = $res->json('slug');
        $this->assertSame('vikend-vo-viedni', $slug);
        $this->assertSame('12. – 14. apríl 2026', $res->json('date_display'));
        $this->assertSame('apr 2026', $res->json('date_short'));

        $this->patchJson("/api/v1/moments/{$slug}", ['title' => 'Viedeň inak'])
            ->assertOk()
            ->assertJsonPath('title', 'Viedeň inak');

        $this->deleteJson("/api/v1/moments/{$slug}")->assertNoContent();
        $this->getJson("/api/v1/moments/{$slug}")->assertNotFound();
    }

    public function test_photo_upload_is_optimized_to_webp_with_thumbnail(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $moment = \App\Models\Moment::create([
            'slug' => 'foto-test', 'title' => 'Foto test', 'place' => 'doma',
            'place_short' => 'doma', 'date_start' => '2026-07-01',
            'date_display' => '1. júl 2026', 'date_short' => 'júl 2026', 'seed' => 'home',
        ]);

        $file = \Illuminate\Http\Testing\File::image('velka.jpg', 5000, 3750);

        $res = $this->post('/api/v1/photos', [
            'type' => 'moment', 'id' => $moment->id, 'files' => [$file],
        ], ['Accept' => 'application/json'])->assertCreated();

        $photo = \App\Models\Photo::first();
        $this->assertStringEndsWith('.webp', $photo->path);
        $this->assertStringEndsWith('-thumb.webp', $photo->thumb_path);
        \Storage::disk('public')->assertExists($photo->path);
        \Storage::disk('public')->assertExists($photo->thumb_path);

        // hlavná fotka zmenšená na max 4096 px
        [$w, $h] = getimagesizefromstring(\Storage::disk('public')->get($photo->path));
        $this->assertLessThanOrEqual(4096, max($w, $h));

        // miniatúra max 480 px
        [$tw, $th] = getimagesizefromstring(\Storage::disk('public')->get($photo->thumb_path));
        $this->assertLessThanOrEqual(480, max($tw, $th));

        $this->assertArrayHasKey('thumb_url', $res->json()[0]);
    }

    public function test_photo_upload_stores_dimensions(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $moment = \App\Models\Moment::create([
            'slug' => 'rozmery-test', 'title' => 'Rozmery', 'place' => 'doma',
            'place_short' => 'doma', 'date_start' => '2026-07-03',
            'date_display' => '3. júl 2026', 'date_short' => 'júl 2026', 'seed' => 'home',
        ]);

        // fotka na výšku — appka podľa toho vyberá políčko v koláži
        $res = $this->post('/api/v1/photos', [
            'type' => 'moment', 'id' => $moment->id,
            'files' => [\Illuminate\Http\Testing\File::image('nastojato.jpg', 1200, 1600)],
        ], ['Accept' => 'application/json'])->assertCreated();

        $photo = \App\Models\Photo::first();
        $this->assertSame(1200, $photo->width);
        $this->assertSame(1600, $photo->height);

        // rozmery musia prísť aj do appky, inak jej sú nanič
        $this->assertSame(1200, $res->json('0.width'));
        $this->assertSame(1600, $res->json('0.height'));

        // a musia sedieť so súborom, ktorý sa naozaj uložil
        [$w, $h] = getimagesizefromstring(\Storage::disk('public')->get($photo->path));
        $this->assertSame([$w, $h], [$photo->width, $photo->height]);
    }

    public function test_large_photo_keeps_dimensions_of_the_stored_file(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $moment = \App\Models\Moment::create([
            'slug' => 'velka-test', 'title' => 'Veľká', 'place' => 'doma',
            'place_short' => 'doma', 'date_start' => '2026-07-04',
            'date_display' => '4. júl 2026', 'date_short' => 'júl 2026', 'seed' => 'home',
        ]);

        $this->post('/api/v1/photos', [
            'type' => 'moment', 'id' => $moment->id,
            'files' => [\Illuminate\Http\Testing\File::image('velka.jpg', 5000, 3750)],
        ], ['Accept' => 'application/json'])->assertCreated();

        $photo = \App\Models\Photo::first();

        // uložená je zmenšená verzia — rozmery patria jej, nie originálu
        $this->assertSame(4096, $photo->width);
        $this->assertSame(3072, $photo->height);
    }

    public function test_photo_comments_form_a_thread_with_authors(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $moment = \App\Models\Moment::create([
            'slug' => 'rozhovor-test', 'title' => 'Rozhovor', 'place' => 'doma',
            'place_short' => 'doma', 'date_start' => '2026-07-05',
            'date_display' => '5. júl 2026', 'date_short' => 'júl 2026', 'seed' => 'home',
        ]);

        $this->post('/api/v1/photos', [
            'type' => 'moment', 'id' => $moment->id,
            'files' => [\Illuminate\Http\Testing\File::image('a.jpg', 800, 600)],
        ], ['Accept' => 'application/json'])->assertCreated();

        $photo = \App\Models\Photo::first();

        // autor sa berie z prihláseného používateľa, nie z požiadavky
        $this->postJson("/api/v1/photos/{$photo->id}/comments", ['text' => '  Tu ma naučila plávať  ', 'who' => 'S'])
            ->assertCreated()
            ->assertJsonPath('text', 'Tu ma naučila plávať')
            ->assertJsonPath('who', 'M');

        $this->actingAs(User::factory()->create(['name' => 'S', 'email' => 's@sm.app']));
        $this->postJson("/api/v1/photos/{$photo->id}/comments", ['text' => 'A ja som sa bála'])
            ->assertCreated()
            ->assertJsonPath('who', 'S');

        // vlákno chodí s momentom v poradí, v akom vznikalo
        $photos = $this->getJson('/api/v1/moments/rozhovor-test')->json('photos');
        $this->assertSame(['M', 'S'], array_column($photos[0]['comments'], 'who'));
        $this->assertSame('Tu ma naučila plávať', $photos[0]['comments'][0]['text']);
        $this->assertNotEmpty($photos[0]['comments'][0]['when']);

        // priveľa textu na jednu správu sa neuloží
        $this->postJson("/api/v1/photos/{$photo->id}/comments", ['text' => str_repeat('a', 501)])
            ->assertStatus(422);
    }

    public function test_kazdy_ma_na_fotke_jednu_reakciu(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $moment = \App\Models\Moment::create([
            'slug' => 'reakcie-test', 'title' => 'Reakcie', 'place' => 'doma',
            'place_short' => 'doma', 'date_start' => '2026-07-07',
            'date_display' => '7. júl 2026', 'date_short' => 'júl 2026', 'seed' => 'home',
        ]);

        $this->post('/api/v1/photos', [
            'type' => 'moment', 'id' => $moment->id,
            'files' => [\Illuminate\Http\Testing\File::image('a.jpg', 800, 600)],
        ], ['Accept' => 'application/json'])->assertCreated();

        $id = \App\Models\Photo::first()->id;

        // autor sa berie z prihlásenia, nie z požiadavky
        $this->postJson("/api/v1/photos/{$id}/reaction", ['emoji' => '❤️', 'who' => 'S'])
            ->assertOk()
            ->assertExactJson([['who' => 'M', 'emoji' => '❤️']]);

        // druhá reakcia toho istého prvú nahradí
        $this->postJson("/api/v1/photos/{$id}/reaction", ['emoji' => '😂'])
            ->assertExactJson([['who' => 'M', 'emoji' => '😂']]);

        $this->actingAs(User::factory()->create(['name' => 'S', 'email' => 's@sm.app']));
        $this->postJson("/api/v1/photos/{$id}/reaction", ['emoji' => '🫶🏽'])->assertOk();

        // chodia s momentom
        $this->assertSame(
            [['who' => 'M', 'emoji' => '😂'], ['who' => 'S', 'emoji' => '🫶🏽']],
            $this->getJson('/api/v1/moments/reakcie-test')->json('photos.0.reactions'),
        );

        // zrušiť sa dá len vlastná, a opakované zrušenie nie je chyba
        $this->deleteJson("/api/v1/photos/{$id}/reaction")->assertExactJson([['who' => 'M', 'emoji' => '😂']]);
        $this->deleteJson("/api/v1/photos/{$id}/reaction")->assertOk();

        foreach (['', 'ahoj', 'a', '7', '!', '❤️❤️', '<b>', '❤️a'] as $zle) {
            $this->postJson("/api/v1/photos/{$id}/reaction", ['emoji' => $zle])->assertUnprocessable();
        }

        // so zmazanou fotkou odídu aj reakcie
        $this->assertDatabaseCount('photo_reactions', 1);
        $this->deleteJson("/api/v1/photos/{$id}")->assertNoContent();
        $this->assertDatabaseCount('photo_reactions', 0);
    }

    public function test_only_own_comment_can_be_deleted(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $moment = \App\Models\Moment::create([
            'slug' => 'mazanie-test', 'title' => 'Mazanie', 'place' => 'doma',
            'place_short' => 'doma', 'date_start' => '2026-07-06',
            'date_display' => '6. júl 2026', 'date_short' => 'júl 2026', 'seed' => 'home',
        ]);

        $this->post('/api/v1/photos', [
            'type' => 'moment', 'id' => $moment->id,
            'files' => [\Illuminate\Http\Testing\File::image('a.jpg', 800, 600)],
        ], ['Accept' => 'application/json'])->assertCreated();

        $photo = \App\Models\Photo::first();
        $mine = $this->postJson("/api/v1/photos/{$photo->id}/comments", ['text' => 'moja'])->json('id');

        $this->actingAs(User::factory()->create(['name' => 'S', 'email' => 's@sm.app']));
        $this->deleteJson("/api/v1/photo-comments/{$mine}")->assertForbidden();

        $hers = $this->postJson("/api/v1/photos/{$photo->id}/comments", ['text' => 'moja tiež'])->json('id');
        $this->deleteJson("/api/v1/photo-comments/{$hers}")->assertNoContent();

        $this->assertSame(1, \App\Models\PhotoComment::count());

        // so zmazanou fotkou odíde aj rozhovor pod ňou
        $this->deleteJson("/api/v1/photos/{$photo->id}")->assertNoContent();
        $this->assertSame(0, \App\Models\PhotoComment::count());
    }

    public function test_photo_upload_with_full_flag_keeps_the_original(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $moment = \App\Models\Moment::create([
            'slug' => 'original-test', 'title' => 'Originál', 'place' => 'doma',
            'place_short' => 'doma', 'date_start' => '2026-07-02',
            'date_display' => '2. júl 2026', 'date_short' => 'júl 2026', 'seed' => 'home',
        ]);

        $file = \Illuminate\Http\Testing\File::image('velka.jpg', 5000, 3750);
        $original = file_get_contents($file->getRealPath());

        $this->post('/api/v1/photos', [
            'type' => 'moment', 'id' => $moment->id, 'files' => [$file], 'full' => '1',
        ], ['Accept' => 'application/json'])->assertCreated();

        $photo = \App\Models\Photo::first();

        // fotka z webu ostáva bit po bite taká, aká prišla — bez zmenšenia aj WebP
        $this->assertStringEndsWith('.jpg', $photo->path);
        $this->assertSame($original, \Storage::disk('public')->get($photo->path));

        // miniatúra sa robí aj tak
        [$tw, $th] = getimagesizefromstring(\Storage::disk('public')->get($photo->thumb_path));
        $this->assertLessThanOrEqual(480, max($tw, $th));
    }

    public function test_cover_photo_moves_to_front(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $moment = \App\Models\Moment::create([
            'slug' => 'cover-test', 'title' => 'Cover test', 'place' => 'doma',
            'place_short' => 'doma', 'date_start' => '2026-07-01',
            'date_display' => '1. júl 2026', 'date_short' => 'júl 2026', 'seed' => 'home',
        ]);

        $this->post('/api/v1/photos', [
            'type' => 'moment', 'id' => $moment->id,
            'files' => [
                \Illuminate\Http\Testing\File::image('prva.jpg', 800, 600),
                \Illuminate\Http\Testing\File::image('druha.jpg', 800, 600),
            ],
        ], ['Accept' => 'application/json'])->assertCreated();

        [$first, $second] = \App\Models\Photo::orderBy('id')->get();

        $this->patchJson("/api/v1/photos/{$second->id}/cover")->assertOk();

        $photos = $this->getJson('/api/v1/moments/cover-test')->json('photos');
        $this->assertSame($second->id, $photos[0]['id']);
        $this->assertTrue($photos[0]['is_cover']);

        // poloha pásu pre karty sa uloží k titulke
        $this->patchJson("/api/v1/photos/{$second->id}/cover", ['focus' => 0.2])->assertOk();
        $this->assertSame(0.2, $this->getJson('/api/v1/moments/cover-test')->json('photos.0.cover_focus'));
        $this->patchJson("/api/v1/photos/{$second->id}/cover", ['focus' => 1.5])->assertUnprocessable();

        // prepnutie na prvú zruší cover druhej
        $this->patchJson("/api/v1/photos/{$first->id}/cover")->assertOk();
        $photos = $this->getJson('/api/v1/moments/cover-test')->json('photos');
        $this->assertSame($first->id, $photos[0]['id']);
        $this->assertFalse($photos[1]['is_cover']);
    }

    public function test_locked_capsule_hides_content(): void
    {
        $this->actingAs($this->actingUser());

        Capsule::create([
            'slug' => 'tajna', 'title' => 'Tajná kapsula', 'by' => 'M',
            'created_date' => now()->subDay(), 'unlock_date' => now()->addYear(),
            'has_letter' => true, 'letter' => 'Tajný list, ktorý nesmie uniknúť.',
            'seed' => 'home',
        ]);

        $this->getJson('/api/v1/capsules/tajna')
            ->assertOk()
            ->assertJsonPath('is_unlocked', false)
            ->assertJsonPath('letter', null);

        Capsule::where('slug', 'tajna')->update(['unlock_date' => now()->subDay()]);

        $this->getJson('/api/v1/capsules/tajna')
            ->assertOk()
            ->assertJsonPath('is_unlocked', true)
            ->assertJsonPath('letter', 'Tajný list, ktorý nesmie uniknúť.');
    }

    public function test_events_include_derived_anniversaries_and_custom(): void
    {
        $this->actingAs($this->actingUser());

        \DB::table('settings')->insert([
            'key' => 'together_since', 'value' => now()->subYears(2)->toDateString(),
        ]);

        $this->postJson('/api/v1/events', [
            'title' => 'Výlet do Ríma', 'date' => now()->addMonth()->toDateString(), 'kind' => 'plan',
        ])->assertCreated();

        $events = $this->getJson('/api/v1/events')->assertOk()->json();

        $kinds = array_unique(array_column($events, 'kind'));
        $this->assertContains('anniv', $kinds);
        $this->assertContains('milestone', $kinds);
        $this->assertContains('plan', $kinds);
    }

    public function test_new_moment_note_collage_and_magazine_notify_the_partner(): void
    {
        \Illuminate\Support\Facades\Http::fake(['exp.host/*' => \Illuminate\Support\Facades\Http::response(['data' => [['status' => 'ok']]])]);
        \Storage::fake('public');

        $me = User::factory()->create(['name' => 'S', 'username' => 's']);
        $partner = User::factory()->create(['name' => 'M', 'username' => 'm']);
        $stranger = User::factory()->create(['name' => 'M', 'username' => 'demo', 'space_id' => 2]);

        // Každý má zaregistrované zariadenie — aj autorka, aj cudzí účet
        foreach ([[$me, 'ja'], [$partner, 'partner'], [$stranger, 'cudzi']] as [$user, $key]) {
            $this->actingAs($user)->postJson('/api/v1/push-token', [
                'token' => "ExponentPushToken[{$key}]", 'platform' => 'ios',
            ])->assertNoContent();
        }

        $this->actingAs($me);
        $this->postJson('/api/v1/moments', ['title' => 'Rím', 'place' => 'Rím, Taliansko', 'date_start' => '2027-03-10'])->assertCreated();
        $this->postJson('/api/v1/notes', ['text' => 'dnes bolo krásne'])->assertCreated();
        $this->postJson('/api/v1/magazines', [
            'title' => 'Náš rok', 'pages' => [['id' => 'a', 'kind' => 'cover', 'title' => 'My']],
        ])->assertCreated();
        $this->postJson('/api/v1/collages', [
            'image' => \Illuminate\Http\UploadedFile::fake()->image('k.jpg', 600, 600), 'title' => 'Koláž z Ríma',
            'layout' => 'grid', 'format' => 'square', 'photos_count' => 2, 'source_type' => 'photos',
        ])->assertCreated();

        $sent = collect(\Illuminate\Support\Facades\Http::recorded())->map(fn ($pair) => $pair[0]->data());
        // Moment a chvíľka sa neohlasujú, len koláž a časopis
        $this->assertCount(2, $sent);

        // Dostane to len partner: nie autorka a nie účet z iného priestoru
        foreach ($sent as $messages) {
            $this->assertSame(['ExponentPushToken[partner]'], array_column($messages, 'to'));
        }

        $this->assertSame('S vytvorila časopis', $sent[0][0]['title']);
        $this->assertStringStartsWith('magazine:', $sent[0][0]['data']['target']);
        $this->assertSame('S vytvorila koláž', $sent[1][0]['title']);
        $this->assertStringStartsWith('collage-view:', $sent[1][0]['data']['target']);
    }

    public function test_moment_and_note_have_a_conversation_and_reply_notifies_partner(): void
    {
        \Illuminate\Support\Facades\Http::fake(['exp.host/*' => \Illuminate\Support\Facades\Http::response(['data' => []])]);

        $m = User::factory()->create(['name' => 'M', 'username' => 'm']);
        $s = User::factory()->create(['name' => 'S', 'username' => 's']);
        \App\Models\PushToken::create(['user_id' => $m->id, 'token' => 'ExponentPushToken[martin]']);

        $this->actingAs($m);
        $slug = $this->postJson('/api/v1/moments', ['title' => 'Rím', 'place' => 'Rím, Taliansko', 'date_start' => '2027-03-10'])->json('slug');
        $noteId = $this->postJson('/api/v1/notes', ['text' => 'dnes bolo krásne'])->json('id');

        // Odpovedá ten druhý; autor sa berie z prihláseného, nie z požiadavky
        $this->actingAs($s);
        $this->postJson("/api/v1/moments/{$slug}/comments", ['text' => '  Chcem ísť znova  ', 'who' => 'M'])
            ->assertCreated()->assertJsonPath('who', 'S')->assertJsonPath('text', 'Chcem ísť znova');
        $this->postJson("/api/v1/notes/{$noteId}/comments", ['text' => 'Aj mne'])->assertCreated();
        $this->postJson("/api/v1/notes/{$noteId}/comments", ['text' => str_repeat('a', 501)])->assertUnprocessable();

        // Vlákno chodí s momentom aj s chvíľkou
        $moment = $this->getJson("/api/v1/moments/{$slug}")->json();
        $this->assertSame(['Chcem ísť znova'], array_column($moment['comments'], 'text'));
        $this->assertNotEmpty($moment['comments'][0]['when']);
        $this->assertSame(['Aj mne'], array_column($this->getJson('/api/v1/notes')->json('0.comments'), 'text'));

        // Martinovi prišli dve správy a vedú rovno k rozhovoru
        $sent = collect(\Illuminate\Support\Facades\Http::recorded())->map(fn ($pair) => $pair[0]->data()[0]);
        $this->assertCount(2, $sent);
        $this->assertSame('S napísala · Rím', $sent[0]['title']);
        $this->assertSame('Chcem ísť znova', $sent[0]['body']);
        $this->assertSame('moment:'.$slug, $sent[0]['data']['target']);
        $this->assertSame('momentka:'.$noteId, $sent[1]['data']['target']);

        // Cudziu správu zmazať nemožno, svoju áno
        $id = $moment['comments'][0]['id'];
        $this->actingAs($m)->deleteJson("/api/v1/comments/{$id}")->assertForbidden();
        $this->actingAs($s)->deleteJson("/api/v1/comments/{$id}")->assertNoContent();

        // So zmazaným momentom zmizne aj rozhovor; chvíľka sa dá vrátiť aj s ním
        $this->postJson("/api/v1/moments/{$slug}/comments", ['text' => 'ešte jedna'])->assertCreated();
        $this->deleteJson("/api/v1/moments/{$slug}")->assertSuccessful();
        $this->deleteJson("/api/v1/notes/{$noteId}")->assertNoContent();
        $this->assertDatabaseCount('comments', 1);
        $this->postJson("/api/v1/notes/{$noteId}/restore")->assertOk()->assertJsonPath('comments.0.text', 'Aj mne');
    }

    /**
     * Skutočná nahrávka, nie `fake()` — ten hlási typ, aký mu povieme. iPhone
     * a Android robia tú istú .m4a, ale server v nej vidí dva rôzne typy.
     */
    private function nahravka(string $telefon): UploadedFile
    {
        return new UploadedFile(base_path("tests/fixtures/hlas-{$telefon}.m4a"), 'hlasovka.m4a', 'audio/mp4', null, true);
    }

    public function test_hlasovka_ide_k_chvilke_k_momentu_aj_do_rozhovoru(): void
    {
        \Illuminate\Support\Facades\Http::fake(['exp.host/*' => \Illuminate\Support\Facades\Http::response(['data' => []])]);
        Storage::fake('public');
        config(['filesystems.media' => 'public']);
        $disk = Storage::disk('public');

        $m = User::factory()->create(['name' => 'M', 'username' => 'm']);
        $s = User::factory()->create(['name' => 'S', 'username' => 's']);
        \App\Models\PushToken::create(['user_id' => $s->id, 'token' => 'ExponentPushToken[sandrika]']);
        $json = ['Accept' => 'application/json'];

        // Chvíľka len z hlasu: text chýba, ale appka staršia než hlasovky čaká reťazec.
        $this->actingAs($m);
        $this->postJson('/api/v1/notes', ['text' => ''])->assertUnprocessable();
        $note = $this->post('/api/v1/notes', [
            'text' => '', 'audio' => $this->nahravka('iphone'), 'audio_duration' => 12, 'audio_peaks' => '0,40,130',
        ], $json)->assertCreated()
            ->assertJsonPath('text', '')
            ->assertJsonPath('voice.who', 'M')
            ->assertJsonPath('voice.duration', 12)
            ->assertJsonPath('voice.peaks', [0, 40, 100])
            ->assertJsonMissingPath('voice.path')
            ->json();
        $this->assertStringEndsWith('.m4a', $note['voice']['url']);
        $this->assertSame($note['voice']['url'], $this->getJson('/api/v1/notes')->json('0.voice.url'));

        // Moment ich môže mať viac; dĺžku musí telefón povedať a obrázok nie je zvuk.
        $slug = $this->postJson('/api/v1/moments', ['title' => 'Rím', 'place' => 'Rím, Taliansko', 'date_start' => '2027-03-10'])
            ->assertJsonPath('voices', [])->json('slug');
        $this->postJson("/api/v1/moments/{$slug}/voices", [])->assertUnprocessable();
        $this->post("/api/v1/moments/{$slug}/voices", ['audio' => $this->nahravka('android')], $json)->assertUnprocessable();
        $this->post("/api/v1/moments/{$slug}/voices", [
            'audio' => UploadedFile::fake()->image('a.jpg'), 'audio_duration' => 3,
        ], $json)->assertUnprocessable();
        $moja = $this->post("/api/v1/moments/{$slug}/voices", ['audio' => $this->nahravka('android'), 'audio_duration' => 3], $json)
            ->assertCreated()->assertJsonPath('peaks', null)->json();
        $this->assertStringEndsWith('.m4a', $moja['url']);

        // Pridanie sa neohlasuje, odpoveď v rozhovore áno — a povie, že je to hlas.
        \Illuminate\Support\Facades\Http::assertNothingSent();
        $this->post("/api/v1/moments/{$slug}/comments", ['audio' => $this->nahravka('iphone'), 'audio_duration' => 67], $json)
            ->assertCreated()->assertJsonPath('text', '')->assertJsonPath('voice.duration', 67);
        $sent = collect(\Illuminate\Support\Facades\Http::recorded())->map(fn ($pair) => $pair[0]->data()[0]);
        $this->assertSame('🎙 hlasovka 1:07', $sent[0]['body']);

        $photoId = $this->post('/api/v1/photos', [
            'type' => 'moment', 'id' => \App\Models\Moment::value('id'), 'files' => [UploadedFile::fake()->image('a.jpg', 800, 600)],
        ], $json)->assertCreated()->json('0.id');
        $this->post("/api/v1/photos/{$photoId}/comments", ['audio' => $this->nahravka('android'), 'audio_duration' => 5], $json)
            ->assertCreated()->assertJsonPath('voice.duration', 5);
        $this->postJson("/api/v1/photos/{$photoId}/comments", ['text' => ' '])->assertUnprocessable();

        $moment = $this->getJson('/api/v1/moments')->json('0');
        $this->assertSame([3], array_column($moment['voices'], 'duration'));
        $this->assertSame(67, $moment['comments'][0]['voice']['duration']);
        $this->assertSame(5, $moment['photos'][0]['comments'][0]['voice']['duration']);

        // Zmazať sa dá len vlastná a cez túto adresu len tá pri momente.
        $this->actingAs($s)->deleteJson("/api/v1/voices/{$moja['id']}")->assertForbidden();
        $this->actingAs($m)->deleteJson("/api/v1/voices/{$moment['comments'][0]['voice']['id']}")->assertNotFound();
        $this->deleteJson("/api/v1/voices/{$moja['id']}")->assertNoContent();
        $this->assertCount(3, $disk->allFiles('audio/voices'));

        // S momentom odídu hlasovky zo všetkých jeho rozhovorov, aj zo súborov.
        $this->deleteJson("/api/v1/moments/{$slug}")->assertNoContent();
        $this->assertCount(1, $disk->allFiles('audio/voices'));
        $this->assertDatabaseCount('voices', 1);
    }

    public function test_hlasovka_sa_da_v_chvilke_vymenit_odobrat_a_vrati_sa_s_nou(): void
    {
        Storage::fake('public');
        config(['filesystems.media' => 'public']);
        $disk = Storage::disk('public');
        $json = ['Accept' => 'application/json'];

        $this->actingAs(User::factory()->create(['name' => 'S', 'username' => 's']));
        $id = $this->post('/api/v1/notes', ['audio' => $this->nahravka('iphone'), 'audio_duration' => 4], $json)->json('id');

        // Úprava, ktorá o hlasovke nevie (web, staršia appka), ju nechá tak.
        $this->patchJson("/api/v1/notes/{$id}", ['text' => ''])->assertOk()->assertJsonPath('voice.duration', 4);

        $this->post("/api/v1/notes/{$id}", ['audio' => $this->nahravka('android'), 'audio_duration' => 9], $json)
            ->assertOk()->assertJsonPath('voice.duration', 9);
        $this->assertCount(1, $disk->allFiles('audio/voices'));

        $this->deleteJson("/api/v1/notes/{$id}")->assertNoContent();
        $this->postJson("/api/v1/notes/{$id}/restore")->assertOk()->assertJsonPath('voice.duration', 9);

        // Bez hlasu aj bez textu by z chvíľky nič neostalo.
        $this->patchJson("/api/v1/notes/{$id}", ['text' => '', 'remove_audio' => true])->assertUnprocessable();
        $this->patchJson("/api/v1/notes/{$id}", ['text' => 'radšej napíšem', 'remove_audio' => true])
            ->assertOk()->assertJsonPath('voice', null);
        $this->assertSame([], $disk->allFiles('audio/voices'));
    }

    public function test_hlasovka_ktora_sa_neulozila_nenecha_prazdnu_spravu(): void
    {
        config(['filesystems.media' => 'public']);
        $m = User::factory()->create(['name' => 'M', 'username' => 'm']);
        $id = $this->actingAs($m)->postJson('/api/v1/notes', ['text' => 'ahoj'])->json('id');

        Storage::shouldReceive('disk')->andReturnSelf();
        Storage::shouldReceive('put')->andReturn(false);
        $this->post("/api/v1/notes/{$id}/comments", ['audio' => $this->nahravka('iphone'), 'audio_duration' => 4], ['Accept' => 'application/json'])
            ->assertStatus(500);

        $this->assertDatabaseCount('comments', 0);
        $this->assertDatabaseCount('voices', 0);
    }

    public function test_na_moment_a_chvilku_sa_da_reagovat(): void
    {
        \Illuminate\Support\Facades\Http::fake();

        $m = User::factory()->create(['name' => 'M', 'username' => 'm']);
        $s = User::factory()->create(['name' => 'S', 'username' => 's']);
        \App\Models\PushToken::create(['user_id' => $s->id, 'token' => 'ExponentPushToken[sandrika]']);

        $this->actingAs($m);
        $slug = $this->postJson('/api/v1/moments', ['title' => 'Rím', 'place' => 'Rím, Taliansko', 'date_start' => '2027-03-10'])
            ->assertJsonPath('reactions', [])->json('slug');
        $noteId = $this->postJson('/api/v1/notes', ['text' => 'dnes bolo krásne'])
            ->assertJsonPath('reactions', [])->json('id');
        $kam = ["/api/v1/moments/{$slug}/reaction", "/api/v1/notes/{$noteId}/reaction"];

        foreach ($kam as $url) {
            // autor sa berie z prihlásenia a druhá reakcia tú prvú nahradí
            $this->actingAs($m)->postJson($url, ['emoji' => '❤️', 'who' => 'S'])
                ->assertOk()->assertExactJson([['who' => 'M', 'emoji' => '❤️']]);
            $this->postJson($url, ['emoji' => '😂'])->assertExactJson([['who' => 'M', 'emoji' => '😂']]);
            $this->actingAs($s)->postJson($url, ['emoji' => '🫶🏽'])->assertOk();

            foreach (['', 'ahoj', '7', '❤️❤️'] as $zle) {
                $this->postJson($url, ['emoji' => $zle])->assertUnprocessable();
            }
        }

        // chodia s momentom aj s chvíľkou
        $obaja = [['who' => 'M', 'emoji' => '😂'], ['who' => 'S', 'emoji' => '🫶🏽']];
        $this->assertSame($obaja, $this->getJson("/api/v1/moments/{$slug}")->json('reactions'));
        $this->assertSame($obaja, $this->getJson('/api/v1/moments')->json('0.reactions'));
        $this->assertSame($obaja, $this->getJson('/api/v1/notes')->json('0.reactions'));

        // zrušiť sa dá len vlastná, a opakované zrušenie nie je chyba
        foreach ($kam as $url) {
            $this->deleteJson($url)->assertExactJson([['who' => 'M', 'emoji' => '😂']]);
            $this->deleteJson($url)->assertOk();
        }

        // reakcia druhému na telefón nepípne
        \Illuminate\Support\Facades\Http::assertNothingSent();

        // so zmazaným momentom zmiznú; chvíľka sa dá vrátiť aj s nimi
        $this->deleteJson("/api/v1/moments/{$slug}")->assertSuccessful();
        $this->assertDatabaseCount('reactions', 1);
        $this->deleteJson("/api/v1/notes/{$noteId}")->assertNoContent();
        $this->postJson("/api/v1/notes/{$noteId}/restore")->assertOk()->assertJsonPath('reactions.0.emoji', '😂');
    }

    public function test_push_failure_never_breaks_saving_and_dead_tokens_are_dropped(): void
    {
        $me = User::factory()->create(['name' => 'M', 'username' => 'm']);
        $partner = User::factory()->create(['name' => 'S', 'username' => 's']);
        \App\Models\PushToken::create(['user_id' => $partner->id, 'token' => 'ExponentPushToken[stary]']);

        // Expo nedostupné: časopis sa aj tak uloží
        \Illuminate\Support\Facades\Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'));
        $this->actingAs($me)->postJson('/api/v1/magazines', ['title' => 'Náš rok', 'pages' => [['id' => 'a', 'kind' => 'cover', 'title' => 'My']]])->assertCreated();
        $this->assertDatabaseCount('push_tokens', 1);

        // Odinštalovaná appka: token zmizne, nech sa naň už neposiela
        \Illuminate\Support\Facades\Http::swap(new \Illuminate\Http\Client\Factory);
        \Illuminate\Support\Facades\Http::fake(['exp.host/*' => \Illuminate\Support\Facades\Http::response([
            'data' => [['status' => 'error', 'details' => ['error' => 'DeviceNotRegistered']]],
        ])]);
        $this->postJson('/api/v1/magazines', ['title' => 'Náš rok', 'pages' => [['id' => 'a', 'kind' => 'cover', 'title' => 'My']]])->assertCreated();
        $this->assertDatabaseCount('push_tokens', 0);
    }

    public function test_push_token_follows_the_device_and_is_removed_on_logout(): void
    {
        $m = User::factory()->create(['name' => 'M', 'username' => 'm']);
        $s = User::factory()->create(['name' => 'S', 'username' => 's']);
        $token = 'ExponentPushToken[telefon]';

        $this->actingAs($m)->postJson('/api/v1/push-token', ['token' => $token, 'platform' => 'android'])->assertNoContent();
        // Na tom istom telefóne sa prihlási druhý — token prejde na neho, nezdvojí sa
        $this->actingAs($s)->postJson('/api/v1/push-token', ['token' => $token])->assertNoContent();
        $this->assertDatabaseCount('push_tokens', 1);
        $this->assertDatabaseHas('push_tokens', ['token' => $token, 'user_id' => $s->id]);

        // Cudzí token zmazať nejde, vlastný áno
        $this->actingAs($m)->deleteJson('/api/v1/push-token', ['token' => $token])->assertNoContent();
        $this->assertDatabaseCount('push_tokens', 1);
        $this->actingAs($s)->deleteJson('/api/v1/push-token', ['token' => $token])->assertNoContent();
        $this->assertDatabaseCount('push_tokens', 0);

        $this->postJson('/api/v1/push-token', ['token' => 'nezmysel'])->assertUnprocessable();
    }

    public function test_event_can_be_edited_and_deleted(): void
    {
        $this->actingAs($this->actingUser());

        $id = $this->postJson('/api/v1/events', [
            'title' => 'Výlet do Ríma', 'date' => '2027-03-10', 'date_end' => '2027-03-14',
            'kind' => 'trip', 'icon' => '✈', 'note' => 'letenky kúpené',
        ])->assertCreated()->json('id');

        // Úprava prepíše všetko: bez date_end a poznámky ostane jednodňová bez poznámky
        $this->patchJson("/api/v1/events/{$id}", [
            'title' => 'Výlet do Neapola', 'date' => '2027-04-02', 'kind' => 'plan', 'icon' => '🍕',
        ])->assertOk()->assertJsonPath('title', 'Výlet do Neapola');

        $event = collect($this->getJson('/api/v1/events')->json())->firstWhere('id', $id);
        $this->assertSame('2027-04-02', $event['date']);
        $this->assertNull($event['date_end']);
        $this->assertNull($event['note']);
        $this->assertSame('plan', $event['kind']);

        $this->patchJson("/api/v1/events/{$id}", ['title' => '', 'date' => '2027-04-02', 'kind' => 'plan'])
            ->assertUnprocessable();
        $this->patchJson('/api/v1/events/999999', ['title' => 'x', 'date' => '2027-04-02', 'kind' => 'plan'])
            ->assertNotFound();

        $this->deleteJson("/api/v1/events/{$id}")->assertNoContent();
        $this->assertNull(collect($this->getJson('/api/v1/events')->json())->firstWhere('id', $id));
    }

    public function test_moment_can_have_several_places_linked_on_the_map(): void
    {
        // Geokóder nech nechodí von — súradnice krajiny tu nehrajú rolu.
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response([], 200)]);
        $this->actingAs($this->actingUser());

        $res = $this->postJson('/api/v1/moments', [
            'title'      => 'Rakúsko na týždeň',
            'date_start' => '2026-07-01',
            'places'     => [
                ['label' => 'Viedeň · Rakúsko', 'short' => 'Viedeň', 'city' => 'Viedeň', 'country' => 'Rakúsko'],
                ['label' => 'Salzburg · Rakúsko', 'short' => 'Salzburg', 'city' => 'Salzburg', 'country' => 'Rakúsko'],
                ['label' => 'Hallstatt · Rakúsko', 'short' => 'Hallstatt', 'city' => 'Hallstatt', 'country' => 'Rakúsko'],
            ],
        ])->assertCreated();

        $slug = $res->json('slug');
        $this->assertCount(3, $res->json('places'));
        $this->assertSame('Viedeň, Salzburg, Hallstatt · Rakúsko', $res->json('place'));
        $this->assertSame('Viedeň, Salzburg +1', $res->json('place_short'));

        $cities = collect(\App\Models\Country::where('name', 'Rakúsko')->first()->cities);
        $this->assertSame(['Viedeň', 'Salzburg', 'Hallstatt'], $cities->pluck('name')->all());
        $this->assertTrue($cities->every(fn ($c) => in_array($slug, $c['momentIds'], true)));

        // Úprava na jedno miesto odpojí moment od ostatných miest
        $res = $this->patchJson("/api/v1/moments/{$slug}", [
            'places' => [['label' => 'Praha · Česko', 'short' => 'Praha', 'city' => 'Praha', 'country' => 'Česko']],
        ])->assertOk();

        $this->assertSame('Praha · Česko', $res->json('place'));
        $this->assertSame('Praha', $res->json('place_short'));
        $austria = collect(\App\Models\Country::where('name', 'Rakúsko')->first()->cities);
        $this->assertTrue($austria->every(fn ($c) => ! in_array($slug, $c['momentIds'], true)));

        // Staršia appka posiela jedno miesto po starom — zoznam miest sa zahodí
        $res = $this->patchJson("/api/v1/moments/{$slug}", ['place' => 'Brno · Česko', 'city' => 'Brno', 'country' => 'Česko'])
            ->assertOk();
        $this->assertNull($res->json('places'));
        $this->assertSame('Brno · Česko', $res->json('place'));
    }

    public function test_moment_needs_a_place_or_places(): void
    {
        $this->actingAs($this->actingUser());
        $this->postJson('/api/v1/moments', ['title' => 'Bez miesta', 'date_start' => '2026-07-01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('place');
    }

    public function test_monthly_collage_is_generated_from_moment_photos(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $moment = \App\Models\Moment::create([
            'slug' => 'kolaz-test', 'title' => 'Koláž test', 'place' => 'Praha',
            'place_short' => 'Praha', 'date_start' => '2026-03-14', 'date_display' => '14. marec 2026',
            'date_short' => 'mar 2026', 'seed' => 'default',
        ]);

        // Dve skutočné fotky na disku — koláž ich musí vedieť načítať a poskladať.
        foreach ([1, 2] as $i) {
            $img = imagecreatetruecolor(600, 400);
            imagefill($img, 0, 0, imagecolorallocate($img, 40 * $i, 90, 60));
            ob_start();
            imagejpeg($img);
            $bytes = ob_get_clean();

            $path = "photos/moments/kolaz-{$i}.jpg";
            \Storage::disk('public')->put($path, $bytes);
            $moment->photos()->create(['path' => $path, 'kind' => 'image', 'sort_order' => $i]);
        }

        $res = $this->getJson('/api/v1/wrapped/2026-03/collage')->assertOk();
        $this->assertSame(2, $res->json('photos'));
        $this->assertNotNull($res->json('url'), 'koláž sa nevygenerovala');

        // Súbor musí naozaj vzniknúť a mať rozmery story
        $files = \Storage::disk('public')->files('collages');
        $this->assertCount(1, $files);
        [$w, $h] = getimagesizefromstring(\Storage::disk('public')->get($files[0]));
        $this->assertSame([1080, 1920], [$w, $h]);
    }

    public function test_monthly_wrapped_opens_only_after_the_month_ends(): void
    {
        $this->actingAs($this->actingUser());
        $this->travelTo('2026-09-26 12:00');

        foreach (['2026-08-10' => 'august', '2026-09-05' => 'september'] as $date => $slug) {
            \App\Models\Moment::create([
                'slug' => $slug, 'title' => ucfirst($slug), 'place' => 'Praha', 'place_short' => 'Praha',
                'date_start' => $date, 'date_display' => $date, 'date_short' => $date, 'seed' => 'default',
            ]);
        }

        $ids = collect($this->getJson('/api/v1/wrapped')->assertOk()->json())->pluck('wrapped_id');
        $this->assertSame(['2026-08'], $ids->all());
        $this->getJson('/api/v1/wrapped/2026-09')->assertNotFound();

        // 1. októbra sa september otvorí
        $this->travelTo('2026-10-01 00:05');
        $ids = collect($this->getJson('/api/v1/wrapped')->json())->pluck('wrapped_id');
        $this->assertSame(['2026-09', '2026-08'], $ids->all());
    }

    public function test_collage_for_unknown_month_is_not_found(): void
    {
        $this->actingAs($this->actingUser());
        $this->getJson('/api/v1/wrapped/1999-01/collage')->assertNotFound();
    }

    public function test_collage_accepts_as_many_photos_as_the_app_lets_you_pick(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $payload = fn (int $count) => [
            'image' => \Illuminate\Http\UploadedFile::fake()->image('kolaz.jpg', 1080, 1080),
            'title' => 'Srdce z fotiek',
            'layout' => 'heart',
            'format' => 'square',
            'photos_count' => $count,
            'source_type' => 'photos',
        ];

        // Srdce má 27 políčok, výber dovolí 30 — pôvodný strop 9 takú koláž odmietol.
        $this->postJson('/api/v1/collages', $payload(30))->assertCreated();
        $this->postJson('/api/v1/collages', $payload(31))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('photos_count');
    }

    public function test_year_collage_follows_the_given_period_not_the_calendar_year(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        // Rok vzťahu 21. 1. 2025 – 20. 1. 2026: jeden moment vnútri, jeden až po ňom.
        foreach (['2025-06-10' => 'vnutri', '2026-08-01' => 'po'] as $date => $slug) {
            $moment = \App\Models\Moment::create([
                'slug' => $slug, 'title' => $slug, 'place' => 'Praha', 'place_short' => 'Praha',
                'date_start' => $date, 'date_display' => $date, 'date_short' => $date, 'seed' => 'default',
            ]);

            $img = imagecreatetruecolor(600, 400);
            ob_start();
            imagejpeg($img);
            \Storage::disk('public')->put("photos/moments/{$slug}.jpg", ob_get_clean());
            $moment->photos()->create(['path' => "photos/moments/{$slug}.jpg", 'kind' => 'image', 'sort_order' => 1]);
        }

        // Bez obdobia platí kalendárny rok 2026 — trafí len moment „po".
        $this->getJson('/api/v1/wrapped/year/2026/collage')->assertOk()->assertJsonPath('photos', 1);

        // S obdobím sa berie rok vzťahu — moment z augusta 2026 doň nepatrí.
        $this->getJson('/api/v1/wrapped/year/2026/collage?from=2025-01-21&to=2026-01-20')
            ->assertOk()
            ->assertJsonPath('photos', 1);
        $this->getJson('/api/v1/wrapped/year/2026/collage?from=2024-01-21&to=2025-01-20')
            ->assertOk()
            ->assertJsonPath('photos', 0);

        $this->getJson('/api/v1/wrapped/year/2026/collage?from=2026-01-20')->assertUnprocessable();
    }

    public function test_capsule_unlocks_at_local_midnight_not_utc(): void
    {
        $this->actingAs($this->actingUser());

        Capsule::create([
            'slug' => 'polnoc', 'title' => 'Polnočná', 'by' => 'M',
            'created_date' => '2026-01-01', 'unlock_date' => '2026-06-02',
            'has_letter' => true, 'letter' => 'Už je druhého.', 'seed' => 'home',
        ]);

        // 23:30 u nás, ešte prvého — zamknutá.
        $this->travelTo(\Carbon\Carbon::parse('2026-06-01 21:30:00', 'UTC'));
        $this->getJson('/api/v1/capsules/polnoc')->assertJsonPath('is_unlocked', false);

        // 00:30 u nás, v UTC stále prvého — už má byť odomknutá.
        $this->travelTo(\Carbon\Carbon::parse('2026-06-01 22:30:00', 'UTC'));
        $this->getJson('/api/v1/capsules/polnoc')
            ->assertJsonPath('is_unlocked', true)
            ->assertJsonPath('letter', 'Už je druhého.');
    }

    public function test_collage_image_from_the_app_is_stored_listed_and_deleted(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $res = $this->postJson('/api/v1/collages', [
            'image' => \Illuminate\Http\UploadedFile::fake()->image('kolaz.jpg', 1080, 1080),
            'title' => 'Praha 2026',
            'subtitle' => 'prvý spoločný výlet',
            'layout' => 'grid',
            'format' => 'square',
            'photos_count' => 4,
            'config' => json_encode(['layout' => 'grid', 'bg' => 'sand', 'stickers' => []]),
            'source_type' => 'photos',
        ])->assertCreated();

        $path = $res->json('path');
        $this->assertStringContainsString('collages/', $path);
        $this->assertTrue(\Storage::disk('public')->exists($path), 'obrázok koláže sa neuložil');

        // Nastavenie sa musí vrátiť ako pole, nie ako reťazec — appka z neho
        // vie koláž znova otvoriť na úpravu
        $this->assertSame('sand', $res->json('config.bg'));

        $this->getJson('/api/v1/collages')->assertOk()->assertJsonCount(1);

        $this->deleteJson('/api/v1/collages/'.$res->json('id'))->assertNoContent();
        $this->assertFalse(\Storage::disk('public')->exists($path), 'súbor koláže zostal na disku');
    }

    public function test_collage_can_be_edited_and_the_old_image_is_removed(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $first = $this->postJson('/api/v1/collages', [
            'image' => \Illuminate\Http\UploadedFile::fake()->image('a.jpg', 1080, 1080),
            'title' => 'Prvá verzia',
            'layout' => 'grid',
            'format' => 'square',
            'photos_count' => 4,
            'config' => json_encode(['cfg' => ['bg' => 'sand'], 'photos' => [['id' => 1]]]),
            'source_type' => 'photos',
        ])->assertCreated();

        $oldPath = $first->json('path');

        $second = $this->post('/api/v1/collages/'.$first->json('id'), [
            'image' => \Illuminate\Http\UploadedFile::fake()->image('b.jpg', 1080, 1350),
            'title' => 'Upravená',
            'layout' => 'stack',
            'format' => 'portrait',
            'photos_count' => 5,
            'config' => json_encode(['cfg' => ['bg' => 'ink'], 'photos' => [['id' => 2]]]),
            'source_type' => 'photos',
        ], ['Accept' => 'application/json'])->assertOk();

        // Ostáva to tá istá koláž, nevzniká druhá
        $this->assertSame($first->json('id'), $second->json('id'));
        $this->getJson('/api/v1/collages')->assertOk()->assertJsonCount(1);

        $this->assertSame('Upravená', $second->json('title'));
        $this->assertSame('ink', $second->json('config.cfg.bg'));
        $this->assertNotSame($oldPath, $second->json('path'));

        // Starý obrázok už na nič neodkazuje
        $this->assertFalse(\Storage::disk('public')->exists($oldPath), 'starý obrázok zostal na disku');
        $this->assertTrue(\Storage::disk('public')->exists($second->json('path')));
    }

    public function test_collage_without_an_image_is_rejected(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $this->postJson('/api/v1/collages', [
            'title' => 'Bez obrázka',
            'layout' => 'grid',
            'format' => 'square',
            'photos_count' => 3,
            'source_type' => 'photos',
        ])->assertStatus(422);
    }

    public function test_gift_goes_to_the_other_user_and_records_being_opened(): void
    {
        \Storage::fake('public');

        $sender = User::factory()->create(['name' => 'S', 'email' => 's@sm.app']);
        $recipient = $this->actingUser();

        $collage = \App\Models\Collage::create([
            'template' => 'grid', 'format' => 'square', 'title' => 'Viedeň',
            'path' => 'collages/x.jpg', 'photos_count' => 3, 'source_type' => 'photos',
        ]);

        $this->actingAs($sender);
        $gift = $this->postJson('/api/v1/gifts', [
            'collage_id' => $collage->id,
            'note' => 'aby si si spomenula',
        ])->assertCreated();

        // Odosielateľ vidí, že darček čaká
        $this->assertTrue($gift->json('sent'));
        $this->assertFalse($gift->json('opened'));
        $this->assertSame('M', $gift->json('to'));

        // Príjemcovi príde ako darček, nie ako odoslaný
        $this->actingAs($recipient);
        $mine = $this->getJson('/api/v1/gifts')->assertOk()->assertJsonCount(1);
        $this->assertFalse($mine->json('0.sent'));
        $this->assertSame('S', $mine->json('0.from'));

        $this->patchJson('/api/v1/gifts/'.$gift->json('id').'/open')
            ->assertOk()
            ->assertJson(['opened' => true]);

        // A odosielateľ to hneď vidí
        $this->actingAs($sender);
        $this->assertTrue($this->getJson('/api/v1/gifts')->json('0.opened'));
    }

    public function test_gift_cannot_be_opened_by_the_sender(): void
    {
        $sender = User::factory()->create(['name' => 'S', 'email' => 's@sm.app']);
        $this->actingUser();

        $collage = \App\Models\Collage::create([
            'template' => 'grid', 'format' => 'square', 'title' => 'Viedeň',
            'path' => 'collages/y.jpg', 'photos_count' => 3, 'source_type' => 'photos',
        ]);

        $this->actingAs($sender);
        $gift = $this->postJson('/api/v1/gifts', ['collage_id' => $collage->id])->assertCreated();

        // Inak by si odosielateľ vlastný darček „otvoril" a druhý by to už nevidel
        $this->patchJson('/api/v1/gifts/'.$gift->json('id').'/open')->assertNotFound();
    }

    public function test_magazine_keeps_its_pages_and_can_be_rewritten(): void
    {
        $this->actingAs($this->actingUser());

        $pages = [
            ['id' => 'a', 'kind' => 'cover', 'photo' => 7, 'title' => 'Náš rok', 'sub' => '2026', 'issue' => 'zima 2026'],
            ['id' => 'b', 'kind' => 'spread', 'title' => 'More', 'photos' => [1, 2, 3], 'text' => 'Tri dni pri vode.', 'variant' => 4],
            ['id' => 'c', 'kind' => 'quote', 'photo' => 5, 'lines' => [['text' => 'Toto bol najlepší deň.', 'who' => 'S']]],
            ['id' => 'd', 'kind' => 'collage', 'collage' => 9],
        ];

        $res = $this->postJson('/api/v1/magazines', [
            'title' => 'Náš rok', 'source_slug' => 'more-2026', 'pages' => $pages,
            // Čo server nepozná, do uloženého časopisu neprejde
            'hack' => 'x',
        ])->assertCreated()->assertJsonPath('pages.1.photos', [1, 2, 3])->assertJsonMissingPath('hack');

        $id = $res->json('id');
        $this->getJson('/api/v1/magazines')->assertOk()->assertJsonCount(1)->assertJsonPath('0.source_slug', 'more-2026');

        // Úprava prepíše strany celé a pôvod nechá na pokoji
        $this->patchJson("/api/v1/magazines/{$id}", [
            'title' => 'Náš rok 2026', 'source_slug' => 'ine', 'pages' => [$pages[0]],
        ])->assertOk()->assertJsonCount(1, 'pages')->assertJsonPath('title', 'Náš rok 2026')
            ->assertJsonPath('source_slug', 'more-2026');

        $this->deleteJson("/api/v1/magazines/{$id}")->assertNoContent();
        $this->getJson('/api/v1/magazines')->assertOk()->assertJsonCount(0);
    }

    public function test_year_magazine_with_a_window_for_every_month_can_be_saved(): void
    {
        $this->actingAs($this->actingUser());

        $months = ['id' => 'okna', 'kind' => 'months', 'photos' => range(1, 12), 'items' => array_fill(0, 12, ['value' => 'jan'])];
        $chapter = ['id' => 'januar', 'kind' => 'chapter', 'photo' => 1, 'title' => 'január', 'text' => "5. Lyže\n20. Kino", 'line' => 'Snežilo celý deň'];

        $this->postJson('/api/v1/magazines', ['title' => 'Náš rok 2026', 'source_slug' => 'year:2026', 'pages' => [$months, $chapter]])
            ->assertCreated()
            ->assertJsonPath('source_slug', 'year:2026')
            ->assertJsonCount(12, 'pages.0.items')
            ->assertJsonPath('pages.1.text', "5. Lyže\n20. Kino");
    }

    public function test_magazine_rejects_unknown_page_kinds_and_empty_issues(): void
    {
        $this->actingAs($this->actingUser());

        $this->postJson('/api/v1/magazines', ['title' => 'Prázdny', 'pages' => []])
            ->assertUnprocessable()->assertJsonValidationErrors(['pages']);

        $this->postJson('/api/v1/magazines', ['title' => 'Zlý', 'pages' => [['id' => 'a', 'kind' => 'video']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['pages.0.kind']);

        $this->postJson('/api/v1/magazines', [
            'title' => 'Veľa', 'pages' => [['id' => 'a', 'kind' => 'spread', 'photos' => range(1, 13)]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['pages.0.photos']);
    }

    public function test_year_magazine_can_be_uploaded_downloaded_and_replaced(): void
    {
        \Storage::fake('public');
        $this->actingAs($this->actingUser());

        $pdf = fn (string $text) => \Illuminate\Http\UploadedFile::fake()->createWithContent('rok.pdf', "%PDF-1.4\n{$text}\n%%EOF");
        $send = fn ($file) => $this->post('/api/v1/wrapped/year/2026/magazine', ['file' => $file], ['Accept' => 'application/json']);

        // Kým ho nikto nenahral, appka má vedieť, že nie je — nie dostať chybu.
        $this->getJson('/api/v1/wrapped/year/2026/magazine')->assertOk()->assertExactJson(['url' => null]);

        $first = $send($pdf('prvý'))->assertCreated()->json('url');
        $this->assertMatchesRegularExpression('~/magazines/[0-9a-f-]{36}$~', $first);
        $this->getJson('/api/v1/wrapped/year/2026/magazine')->assertOk()->assertJsonPath('url', $first);
        $this->getJson('/api/v1/wrapped/year/2025/magazine')->assertOk()->assertJsonPath('url', null);

        // Nová verzia nahradí starú aj na disku.
        $second = $send($pdf('druhý'))->assertCreated()->json('url');
        $this->assertNotSame($first, $second);
        $files = \Storage::disk('public')->files('magazines');
        $this->assertCount(1, $files);
        $this->assertStringEndsWith(basename($files[0]), $second);

        // Čo nie je PDF, časopis neprepíše.
        $send(\Illuminate\Http\UploadedFile::fake()->image('a.jpg'))->assertUnprocessable()->assertJsonValidationErrors(['file']);
        $this->getJson('/api/v1/wrapped/year/2026/magazine')->assertJsonPath('url', $second);
    }

    public function test_year_magazine_needs_login(): void
    {
        $this->getJson('/api/v1/wrapped/year/2026/magazine')->assertUnauthorized();
        $this->postJson('/api/v1/wrapped/year/2026/magazine')->assertUnauthorized();
    }
}
