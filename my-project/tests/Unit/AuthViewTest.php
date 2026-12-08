<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\template\View;
use PHPUnit\Framework\TestCase;

class AuthViewTest extends TestCase
{
    public function testLoginOffersGuestAccessAndRegistrationLink(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $html = $view->fetch('auth/login', [
            'base_url' => '/urban-alert/',
            'csrfToken' => 'test-csrf-token',
            'error' => null,
            'redirect' => '/',
        ]);

        $this->assertStringContainsString(
            'href="/urban-alert/problemes">Continuer en tant qu’invité</a>',
            $html
        );
        $this->assertStringContainsString(
            'href="/urban-alert/inscription">S’inscrire</a>',
            $html
        );
        $this->assertStringContainsString('action="/urban-alert/connexion"', $html);
    }

    public function testRegistrationViewShowsRequestedFieldsAndFixedRole(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $html = $view->fetch('auth/register', [
            'base_url' => '/urban-alert/',
            'csrfToken' => 'test-csrf-token',
            'error' => null,
            'values' => [],
            'communes' => [
                ['id' => 'commune-1', 'nom' => 'Antananarivo'],
            ],
            'escapeHtml' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
        ]);

        foreach ([
            'name="nom"',
            'name="prenom"',
            'name="utilisateur"',
            'name="email"',
            'name="telephone"',
            'name="commune_id"',
            'name="mdp"',
            'name="mdp_confirmation"',
            'value="commune-1"',
            'E-mail (facultatif)',
            'Téléphone (facultatif)',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }

        $this->assertStringNotContainsString('name="role"', $html);
        $this->assertStringContainsString('action="/urban-alert/inscription"', $html);
    }
}
