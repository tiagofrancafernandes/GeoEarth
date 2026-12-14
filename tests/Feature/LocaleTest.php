<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function testDetectsPtBrFromBrowserAcceptLanguageHeader(): void
    {
        $response = $this->withHeaders([
            'Accept-Language' => 'pt-BR,pt;q=0.9,en-US;q=0.8,en;q=0.7',
        ])->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->where('locale', 'pt_BR'));
    }

    public function testDetectsEnFromBrowserAcceptLanguageHeader(): void
    {
        $response = $this->withHeaders([
            'Accept-Language' => 'en-US,en;q=0.9,pt-BR;q=0.8',
        ])->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
    }

    public function testFallsBackToEnForUnsupportedBrowserLanguage(): void
    {
        $response = $this->withHeaders([
            'Accept-Language' => 'fr-FR,fr;q=0.9',
        ])->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
    }

    public function testCanSwitchLocaleAndPersistInSession(): void
    {
        $this->withHeaders(['Accept-Language' => 'en-US'])
            ->post('/locale', ['locale' => 'pt_BR'])
            ->assertRedirect();

        $this->assertSame('pt_BR', session('locale'));

        // Even with Accept-Language: en-US, session locale takes precedence
        $response = $this->withHeaders(['Accept-Language' => 'en-US'])->get('/');
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->where('locale', 'pt_BR'));
    }
}
