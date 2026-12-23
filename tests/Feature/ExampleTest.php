<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    /** Obchod s aplikáciami vyžaduje pravidlá na verejnej adrese bez prihlásenia. */
    public function test_pravidla_ochrany_sukromia_su_verejne(): void
    {
        config(['app.privacy_contact' => 'kontakt@example.com']);

        $this->get('/privacy')
            ->assertStatus(200)
            ->assertSee('Pravidlá ochrany súkromia')
            ->assertSee('mailto:kontakt@example.com', false);
    }

    /** Podľa týchto dvoch súborov telefón otvorí odkaz z NFC nálepky v appke. */
    public function test_domena_potvrdi_ze_patri_k_appke(): void
    {
        config([
            'app_links.ios.team_id' => 'ABCDE12345',
            'app_links.android.sha256' => ['AA:BB'],
        ]);

        $this->get('/.well-known/apple-app-site-association')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('applinks.details.0.appIDs', ['ABCDE12345.com.kingerdev.sm'])
            ->assertJsonPath('applinks.details.0.components', [['/' => '/f/*'], ['/' => '/t/*']]);

        $this->get('/.well-known/assetlinks.json')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('0.target.package_name', 'com.kingerdev.sm')
            ->assertJsonPath('0.target.sha256_cert_fingerprints', ['AA:BB']);
    }

    /** Záznam bez odtlačku je neplatný, preto sa neposiela vôbec. */
    public function test_bez_odtlacku_podpisu_je_zoznam_pre_android_prazdny(): void
    {
        config(['app_links.android.sha256' => []]);

        $this->get('/.well-known/assetlinks.json')->assertOk()->assertExactJson([]);
    }

    /** V telefóne bez appky sa odkaz z nálepky otvorí na webe. */
    public function test_odkaz_z_nalepky_otvori_web(): void
    {
        $this->get('/f/123')->assertOk()->assertViewIs('app');
        $this->get('/t/chvilka/123')->assertOk()->assertViewIs('app');
    }

    /** Bez nastaveného kontaktu stránka nesmie ukázať prázdny odkaz. */
    public function test_pravidla_bez_kontaktu_nemaju_prazdny_odkaz(): void
    {
        config(['app.privacy_contact' => null]);

        $this->get('/privacy')->assertStatus(200)->assertDontSee('mailto:', false);
    }
}
