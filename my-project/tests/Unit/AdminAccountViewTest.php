<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\template\View;
use PHPUnit\Framework\TestCase;

class AdminAccountViewTest extends TestCase
{
    public function testAccountListRendersFiltersTableAndPaginationControls(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $html = $view->fetch('admin/accounts/index', [
            'accounts' => [
                [
                    'id' => 'account-1',
                    'utilisateur' => 'miora',
                    'nom' => 'Ranaivo',
                    'prenom' => 'Miora',
                    'email' => null,
                    'telephone' => null,
                    'commune' => 'Antananarivo',
                    'role_libelle' => 'Citoyen',
                    'actif' => 1,
                    'date_creation' => 1767355200,
                    'date_derniere_connexion' => null,
                ],
            ],
            'roles' => [
                ['id' => 'citoyen', 'libelle' => 'Citoyen'],
            ],
            'filters' => [
                'actif' => '1',
                'role' => 'citoyen',
                'date_creation_min' => '2026-01-02',
                'date_creation_max' => '2026-01-02',
                'date_derniere_connexion_min' => '',
                'date_derniere_connexion_max' => '',
            ],
            'errors' => [],
            'notice' => null,
            'total_accounts' => 11,
            'current_page' => 1,
            'total_pages' => 2,
            'base_url' => '/urban-alert/',
            'wideMain' => true,
            'auth_user' => ['role' => 'administrateur', 'utilisateur' => 'admin'],
            'logout_csrf' => 'logout-token',
            'escapeHtml' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
        ]);

        foreach ([
            'href="/urban-alert/admin/comptes">Comptes</a>',
            'name="actif"',
            'name="role"',
            'name="date_creation_min"',
            'name="date_creation_max"',
            'name="date_derniere_connexion_min"',
            'name="date_derniere_connexion_max"',
            'miora',
            'Citoyen',
            'Page suivante',
            'Modifier',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
    }

    public function testEditingOwnAccountHidesRoleAndStateControls(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $html = $view->fetch('admin/accounts/form', [
            'mode' => 'edit',
            'account' => [
                'id' => 'admin-1',
                'utilisateur' => 'admin',
                'nom' => 'Admin',
                'prenom' => 'Urban',
                'email' => null,
                'telephone' => null,
                'commune' => 'Antananarivo',
                'role_libelle' => 'Administrateur',
                'actif' => 1,
            ],
            'values' => [
                'nom' => 'Admin',
                'prenom' => 'Urban',
                'utilisateur' => 'admin',
                'email' => '',
                'telephone' => '',
                'commune_id' => 'commune-1',
                'role' => 'administrateur',
                'actif' => '1',
            ],
            'errors' => [],
            'isSelf' => true,
            'csrfToken' => 'form-csrf-token',
            'roles' => [
                ['id' => 'administrateur', 'libelle' => 'Administrateur'],
            ],
            'communes' => [
                ['id' => 'commune-1', 'nom' => 'Antananarivo'],
            ],
            'base_url' => '/urban-alert/',
            'auth_user' => ['role' => 'administrateur', 'utilisateur' => 'admin'],
            'logout_csrf' => 'logout-token',
            'escapeHtml' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
        ]);

        $this->assertStringContainsString('laisser vide pour ne pas le modifier', $html);
        $this->assertStringContainsString('Vous ne pouvez pas désactiver votre propre compte', $html);
        $this->assertStringNotContainsString('name="role"', $html);
        $this->assertStringNotContainsString('name="actif"', $html);
    }
}
