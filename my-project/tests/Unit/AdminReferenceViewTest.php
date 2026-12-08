<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\template\View;
use PHPUnit\Framework\TestCase;

class AdminReferenceViewTest extends TestCase
{
    public function testStatusListHasSeparateFilterAndTableCards(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $html = $view->fetch('admin/references/index', [
            'type' => 'statuts',
            'resource' => [
                'title' => 'Statuts',
                'singular' => 'Statut',
                'table' => 'statut_probleme',
                'key' => 'code',
                'search_columns' => ['code', 'libelle'],
                'order_by' => 'ordre, code',
                'has_final_filter' => true,
            ],
            'records' => [
                ['code' => 'signale', 'libelle' => 'Signalé', 'ordre' => 1, 'est_final' => 0],
            ],
            'filters' => ['q' => 'Signalé', 'est_final' => '0'],
            'errors' => [],
            'notice' => null,
            'total_items' => 1,
            'current_page' => 1,
            'total_pages' => 1,
            'base_url' => '/',
            'auth_user' => ['role' => 'administrateur', 'utilisateur' => 'admin'],
            'logout_csrf' => 'logout-token',
            'escapeHtml' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
        ]);

        $this->assertSame(2, substr_count($html, '<section class="card">'));
        $this->assertStringContainsString('name="q"', $html);
        $this->assertStringContainsString('name="est_final"', $html);
        $this->assertStringContainsString('Signalé', $html);
        $this->assertStringContainsString('href="/admin/statuts/nouveau"', $html);
    }

    public function testCommuneCreationFormHasNameAndCurrencyFields(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $html = $view->fetch('admin/references/form', [
            'type' => 'communes',
            'mode' => 'create',
            'resource' => [
                'title' => 'Communes',
                'singular' => 'Commune',
                'table' => 'commune',
                'key' => 'id',
                'search_columns' => ['nom', 'devise'],
                'order_by' => 'nom COLLATE NOCASE, id',
                'has_final_filter' => false,
            ],
            'record' => null,
            'values' => ['nom' => 'Toamasina', 'devise' => 'MGA'],
            'errors' => [],
            'csrfToken' => 'reference-csrf-token',
            'base_url' => '/urban-alert/',
            'auth_user' => ['role' => 'administrateur', 'utilisateur' => 'admin'],
            'logout_csrf' => 'logout-token',
            'escapeHtml' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
        ]);

        $this->assertStringContainsString('action="/urban-alert/admin/communes/nouveau"', $html);
        $this->assertStringContainsString('name="nom"', $html);
        $this->assertStringContainsString('name="devise"', $html);
    }

    public function testEditingProblemTypeDoesNotAllowChangingItsCode(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $html = $view->fetch('admin/references/form', [
            'type' => 'types-problemes',
            'mode' => 'edit',
            'resource' => [
                'title' => 'Types de problème',
                'singular' => 'Type de problème',
                'table' => 'type_probleme',
                'key' => 'code',
                'search_columns' => ['code', 'libelle'],
                'order_by' => 'libelle COLLATE NOCASE, code',
                'has_final_filter' => false,
            ],
            'record' => ['code' => 'route', 'libelle' => 'Route endommagée'],
            'values' => ['libelle' => 'Route endommagée'],
            'errors' => [],
            'csrfToken' => 'reference-csrf-token',
            'base_url' => '/',
            'auth_user' => ['role' => 'administrateur', 'utilisateur' => 'admin'],
            'logout_csrf' => 'logout-token',
            'escapeHtml' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
        ]);

        $this->assertStringContainsString('Code : <strong>route</strong>', $html);
        $this->assertStringNotContainsString('name="code"', $html);
        $this->assertStringContainsString('name="libelle"', $html);
    }
}
