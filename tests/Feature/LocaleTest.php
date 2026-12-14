<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_detects_pt_br_from_browser_accept_language_header(): void
    {
        $response = $this->withHeaders([
            'Accept-Language' => 'pt-BR,pt;q=0.9,en-US;q=0.8,en;q=0.7',
        ])->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->where('locale', 'pt-BR'));
    }

    public function test_detects_en_from_browser_accept_language_header(): void
    {
        $response = $this->withHeaders([
            'Accept-Language' => 'en-US,en;q=0.9,pt-BR;q=0.8',
        ])->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
    }

    public function test_falls_back_to_en_for_unsupported_browser_language(): void
    {
        $response = $this->withHeaders([
            'Accept-Language' => 'fr-FR,fr;q=0.9',
        ])->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
    }

    public function test_can_switch_locale_and_persist_in_session(): void
    {
        $this->withHeaders(['Accept-Language' => 'en-US'])
            ->post('/locale', ['locale' => 'pt-BR'])
            ->assertRedirect();

        $this->assertSame('pt-BR', session('locale'));

        // Even with Accept-Language: en-US, session locale takes precedence
        $response = $this->withHeaders(['Accept-Language' => 'en-US'])->get('/');
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->where('locale', 'pt-BR'));
    }
}
