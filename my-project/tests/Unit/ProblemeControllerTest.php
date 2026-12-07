<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProblemeController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\template\View;
use PHPUnit\Framework\TestCase;

class ProblemeControllerTest extends TestCase
{
    public function testIndexRendersProblemsWithoutExposingIds(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE commune (id TEXT PRIMARY KEY, nom TEXT)');
        $db->exec('CREATE TABLE type_probleme (code TEXT PRIMARY KEY, libelle TEXT)');
        $db->exec('CREATE TABLE statut_probleme (code TEXT PRIMARY KEY, libelle TEXT)');
        $db->exec(
            'CREATE TABLE probleme (
                id TEXT PRIMARY KEY,
                commune_id TEXT NOT NULL,
                type_probleme_code TEXT NOT NULL,
                titre TEXT,
                latitude REAL NOT NULL,
                longitude REAL NOT NULL,
                statut_code TEXT NOT NULL,
                date_creation INTEGER NOT NULL,
                date_maj INTEGER NOT NULL
            )'
        );
        $db->exec("INSERT INTO commune VALUES ('private-commune-id', 'Antananarivo')");
        $db->exec("INSERT INTO type_probleme VALUES ('route', 'Route endommagée ou barrée')");
        $db->exec("INSERT INTO statut_probleme VALUES ('signale', 'Signalé')");
        $db->exec(
            "INSERT INTO probleme VALUES (
                'private-problem-id', 'private-commune-id', 'route',
                'Nid-de-poule sur la route.', -18.8792, 47.5079,
                'signale', 1765140000, 1765140000
            )"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'problemes/index',
                $this->callback(static function (array $data): bool {
                    if (!isset($data['problemes'][0])) {
                        return false;
                    }

                    $probleme = $data['problemes'][0];
                    return $probleme['type_libelle'] === 'Route endommagée ou barrée'
                        && $probleme['description'] === 'Nid-de-poule sur la route.'
                        && !isset($probleme['id'])
                        && !isset($probleme['probleme_id']);
                })
            );

        (new ProblemeController($app, $db))->index();
    }

    public function testProblemViewEscapesDynamicContentAndDoesNotRenderIds(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set([
            'base_url' => '/',
            'csp_nonce' => 'test-nonce',
            'escapeHtml' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
        ]);

        $html = $view->fetch('problemes/index', [
            'problemes' => [[
                'type_libelle' => '<script>alert(1)</script>',
                'description' => '<img src=x onerror=alert(2)>',
                'commune' => 'Antananarivo',
                'latitude' => -18.8792,
                'longitude' => 47.5079,
                'statut_libelle' => 'Signalé',
                'date_creation' => 1765140000,
            ]],
        ]);

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(2)&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(2)>', $html);
        $this->assertStringNotContainsString('probleme_id', $html);
    }
}
