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

    /** Bez nastaveného kontaktu stránka nesmie ukázať prázdny odkaz. */
    public function test_pravidla_bez_kontaktu_nemaju_prazdny_odkaz(): void
    {
        config(['app.privacy_contact' => null]);

        $this->get('/privacy')->assertStatus(200)->assertDontSee('mailto:', false);
    }
}
