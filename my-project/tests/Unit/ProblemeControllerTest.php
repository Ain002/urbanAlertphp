<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProblemeController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use flight\template\View;
use PHPUnit\Framework\TestCase;

class ProblemeControllerTest extends TestCase
{
    public function testIndexRendersProblemsWithoutExposingIds(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('probleme_comment_csrf', str_repeat('a', 64));
        $request = new Request();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);

        $app->expects($this->once())
            ->method('render')
            ->with(
                'problemes/index',
                $this->callback(static function (array $data): bool {
                    if (!isset($data['problemes'][0])) {
                        return false;
                    }

                    $probleme = $data['problemes'][0];
                    $commentaires = $probleme['commentaires'];
                    return $probleme['type_libelle'] === 'Route endommagée ou barrée'
                        && $probleme['description'] === 'Nid-de-poule sur la route.'
                        && !isset($probleme['id'])
                        && !isset($probleme['probleme_id'])
                        && count($commentaires) === 2
                        && $commentaires[0]['auteur'] === 'martin'
                        && $commentaires[0]['texte'] === 'Commentaire récent'
                        && $commentaires[1]['auteur'] === 'Utilisateur anonyme'
                        && $commentaires[1]['texte'] === 'Commentaire ancien'
                        && $data['current_page'] === 1
                        && $data['total_pages'] === 1
                        && $data['csrf_token'] === str_repeat('a', 64);
                })
            );

        (new ProblemeController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        ))->index();
    }

    public function testIndexPaginatesProblemsThreeAtATime(): void
    {
        $db = $this->createDatabase();
        $insertProblem = $db->prepare(
            'INSERT INTO probleme (
                id, commune_id, type_probleme_code, titre, latitude, longitude,
                statut_code, date_creation, date_maj
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        for ($index = 1; $index <= 4; $index++) {
            $insertProblem->execute([
                'extra-problem-' . $index,
                'private-commune-id',
                'route',
                'Description ' . $index,
                -18.9,
                47.5,
                'signale',
                1765140000,
                1765140000 + $index,
            ]);
        }

        $filterDate = date('Y-m-d', 1765140000);
        $request = new Request();
        $request->query->setData([
            'page' => '2',
            'type' => 'route',
            'commune' => 'private-commune-id',
            'statut' => 'signale',
            'date_min' => $filterDate,
            'date_max' => $filterDate,
        ]);
        $session = new Session(['test_mode' => true]);
        $session->set('probleme_comment_csrf', str_repeat('d', 64));
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'problemes/index',
                $this->callback(static function (array $data) use ($filterDate): bool {
                    return count($data['problemes']) === 2
                        && $data['current_page'] === 2
                        && $data['total_pages'] === 2
                        && $data['problemes'][0]['form_id'] === 'extra-problem-1'
                        && $data['problemes'][1]['form_id'] === 'private-problem-id'
                        && $data['filters']['type'] === 'route'
                        && $data['filters']['commune'] === 'private-commune-id'
                        && $data['previous_page_url'] === '/problemes?type=route'
                            . '&commune=private-commune-id&statut=signale&date_min=' . $filterDate
                            . '&date_max=' . $filterDate;
                })
            );

        (new ProblemeController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        ))->index();
    }

    public function testIndexFiltersByTypeCommuneAndInclusiveDateRange(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO commune VALUES ('second-commune-id', 'Toamasina')");
        $db->exec("INSERT INTO type_probleme VALUES ('eau', 'Coupure d''eau')");
        $insertProblem = $db->prepare(
            'INSERT INTO probleme (
                id, commune_id, type_probleme_code, titre, latitude, longitude,
                statut_code, date_creation, date_maj
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ([
            ['water-in-range', 1765140000, 'Dans la période'],
            ['water-before', 1765140000 - 86400, 'Avant la période'],
            ['water-after', 1765140000 + 86400, 'Après la période'],
        ] as [$id, $createdAt, $title]) {
            $insertProblem->execute([
                $id,
                'second-commune-id',
                'eau',
                $title,
                -18.9,
                47.5,
                'signale',
                $createdAt,
                $createdAt,
            ]);
        }

        $filterDate = date('Y-m-d', 1765140000);
        $request = new Request();
        $request->query->setData([
            'type' => 'eau',
            'commune' => 'second-commune-id',
            'date_min' => $filterDate,
            'date_max' => $filterDate,
        ]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'problemes/index',
                $this->callback(static function (array $data): bool {
                    return count($data['problemes']) === 1
                        && $data['problemes'][0]['form_id'] === 'water-in-range'
                        && $data['problemes'][0]['description'] === 'Dans la période'
                        && $data['filters']['type'] === 'eau'
                        && $data['filters']['commune'] === 'second-commune-id';
                })
            );

        (new ProblemeController(
            $app,
            $db,
            new Session(['test_mode' => true]),
            new Config(['app' => ['base_url' => '/']])
        ))->index();
    }

    public function testIndexFiltersByStatus(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO statut_probleme VALUES ('en_traitement', 'En traitement', 2, 0)");
        $db->exec(
            "INSERT INTO probleme VALUES (
                'other-status-problem', 'private-commune-id', 'route',
                'Problème en traitement.', -18.9, 47.5,
                'en_traitement', 1765140000, 1765140001
            )"
        );

        $request = new Request();
        $request->query->setData(['statut' => 'signale']);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'problemes/index',
                $this->callback(static function (array $data): bool {
                    return count($data['problemes']) === 1
                        && $data['problemes'][0]['form_id'] === 'private-problem-id'
                        && $data['filters']['statut'] === 'signale';
                })
            );

        (new ProblemeController(
            $app,
            $db,
            new Session(['test_mode' => true]),
            new Config(['app' => ['base_url' => '/']])
        ))->index();
    }

    public function testShowRendersProblemDetailsAndOpenStreetMapLocation(): void
    {
        $db = $this->createDatabase();
        $rendered = null;
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->willReturnCallback(static function ($view, $data) use (&$rendered): void {
                $rendered = [$view, $data];
            });

        (new ProblemeController(
            $app,
            $db,
            new Session(['test_mode' => true]),
            new Config(['app' => ['base_url' => '/']])
        ))->show('private-problem-id');

        $this->assertNotNull($rendered);
        $this->assertSame('problemes/show', $rendered[0]);
        $this->assertSame('Route endommagée ou barrée', $rendered[1]['probleme']['type_libelle']);
        $this->assertSame('Nid-de-poule sur la route.', $rendered[1]['probleme']['description']);
        $this->assertStringContainsString(
            'https://www.openstreetmap.org/export/embed.html?',
            $rendered[1]['map_url']
        );
        $this->assertStringContainsString('marker=-18.879200%2C47.507900', $rendered[1]['map_url']);
    }

    public function testShowReturnsNotFoundForUnknownProblem(): void
    {
        $db = $this->createDatabase();
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt'])
            ->getMock();
        $app->expects($this->once())->method('halt')->with(404, 'Problème introuvable.');
        $app->expects($this->never())->method('render');

        (new ProblemeController(
            $app,
            $db,
            new Session(['test_mode' => true]),
            new Config(['app' => ['base_url' => '/']])
        ))->show('not-a-problem');
    }

    public function testAddCommentStoresPublicCommentWithNullAuthorAndRedirects(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('probleme_comment_csrf', str_repeat('b', 64));

        $request = new Request();
        $request->data->setData([
            'probleme_id' => 'private-problem-id',
            'csrf_token' => str_repeat('b', 64),
            'texte' => 'Nouveau commentaire',
            'page' => '2',
        ]);

        $response = $this->getMockBuilder(Response::class)->getMock();
        $response->expects($this->once())->method('clearBody')->willReturnSelf();
        $response->expects($this->once())->method('status')->with(303)->willReturnSelf();
        $response->expects($this->once())
            ->method('header')
            ->with('Location', '/urban-alert/problemes?page=2')
            ->willReturnSelf();
        $response->expects($this->once())->method('send');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);

        $controller = new ProblemeController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/urban-alert/']])
        );
        $controller->addComment();

        $comment = $db->fetchRow(
            'SELECT auteur_id, visibilite, texte FROM commentaire WHERE texte = ?',
            ['Nouveau commentaire']
        );
        $this->assertNotNull($comment);
        $this->assertNull($comment['auteur_id']);
        $this->assertSame('public', $comment['visibilite']);
        $this->assertSame('Nouveau commentaire', $comment['texte']);
    }

    public function testAddCommentRejectsInvalidCsrfToken(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('probleme_comment_csrf', str_repeat('c', 64));

        $request = new Request();
        $request->data->setData([
            'probleme_id' => 'private-problem-id',
            'csrf_token' => 'invalid-token',
            'texte' => 'Commentaire rejeté',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('halt')->with(403, 'Jeton de sécurité invalide.');

        $controller = new ProblemeController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        );
        $controller->addComment();

        $comments = $db->fetchAll('SELECT texte FROM commentaire');
        $this->assertCount(3, $comments);
    }

    public function testProblemViewEscapesDynamicContentAndDoesNotRenderIds(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set([
            'base_url' => '/',
            'csp_nonce' => 'test-nonce',
            'csrf_token' => 'test-csrf-token',
            'current_page' => 1,
            'total_pages' => 2,
            'type_options' => [['code' => 'route', 'libelle' => 'Route']],
            'commune_options' => [['id' => 'private-commune-id', 'nom' => 'Antananarivo']],
            'status_options' => [
                ['code' => 'signale', 'libelle' => 'Signalé'],
                ['code' => 'en_traitement', 'libelle' => 'En traitement'],
            ],
            'filters' => [
                'type' => '',
                'commune' => '',
                'statut' => 'signale',
                'date_min' => '',
                'date_max' => '',
            ],
            'previous_page_url' => null,
            'next_page_url' => '/problemes?page=2',
            'escapeHtml' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
        ]);

        $html = $view->fetch('problemes/index', [
            'problemes' => [[
                'form_id' => 'private-problem-id',
                'type_libelle' => '<script>alert(1)</script>',
                'description' => '<img src=x onerror=alert(2)>',
                'commune' => 'Antananarivo',
                'latitude' => -18.8792,
                'longitude' => 47.5079,
                'statut_libelle' => 'Signalé',
                'date_creation' => 1765140000,
                'commentaires' => [[
                    'auteur' => '<svg onload=alert(3)>',
                    'date_creation' => 1765140000,
                    'texte' => '<iframe src=x></iframe>',
                ], [
                    'auteur' => 'Aïcha Martin',
                    'date_creation' => 1765140000,
                    'texte' => 'Deuxième commentaire',
                ], [
                    'auteur' => 'Boris Dupont',
                    'date_creation' => 1765140000,
                    'texte' => 'Troisième commentaire',
                ], [
                    'auteur' => 'Nora',
                    'date_creation' => 1765140000,
                    'texte' => 'Quatrième commentaire',
                ]],
            ]],
        ]);

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(2)&gt;', $html);
        $this->assertStringContainsString('&lt;svg onload=alert(3)&gt;', $html);
        $this->assertStringContainsString('&lt;iframe src=x&gt;&lt;/iframe&gt;', $html);
        $this->assertStringContainsString('class="problem-status-badge">Signalé</span>', $html);
        $this->assertStringContainsString('Voir plus', $html);
        $this->assertStringContainsString('data-additional-comment hidden', $html);
        $this->assertStringContainsString('name="probleme_id"', $html);
        $this->assertStringContainsString('name="csrf_token"', $html);
        $this->assertStringContainsString('name="page" value="1"', $html);
        $this->assertStringContainsString('name="type"', $html);
        $this->assertStringContainsString('name="commune"', $html);
        $this->assertStringContainsString('name="statut"', $html);
        $this->assertMatchesRegularExpression('/value="signale"\s+selected/', $html);
        $this->assertStringContainsString('name="date_min"', $html);
        $this->assertStringContainsString('name="date_max"', $html);
        $this->assertStringContainsString('class="problem-pagination"', $html);
        $this->assertStringContainsString('href="/problemes?page=2"', $html);
        $this->assertStringContainsString('class="problem-card-link"', $html);
        $this->assertStringContainsString('href="/problemes/private-problem-id"', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(2)>', $html);
        $this->assertStringNotContainsString('private-problem-id', strip_tags($html));
    }

    public function testProblemDetailsViewDisplaysStatusBadgeAndMap(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set([
            'base_url' => '/',
            'csp_nonce' => 'test-nonce',
            'escapeHtml' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
        ]);

        $html = $view->fetch('problemes/show', [
            'probleme' => [
                'type_libelle' => 'Route endommagée',
                'description' => 'Nid-de-poule à réparer',
                'commune' => 'Antananarivo',
                'latitude' => -18.8792,
                'longitude' => 47.5079,
                'statut_libelle' => 'En traitement',
                'date_creation' => 1765140000,
            ],
            'map_url' => 'https://www.openstreetmap.org/export/embed.html?marker=-18.8792%2C47.5079',
        ]);

        $this->assertStringContainsString('class="problem-status-badge">En traitement</span>', $html);
        $this->assertStringContainsString('class="detail-toolbar"', $html);
        $this->assertStringContainsString('title="Carte OpenStreetMap montrant la position du problème"', $html);
        $this->assertStringContainsString('src="https://www.openstreetmap.org/export/embed.html?', $html);
        $this->assertStringNotContainsString('Ouvrir la carte sur OpenStreetMap', $html);
        $this->assertStringNotContainsString('target="_blank"', $html);
        $this->assertLessThan(
            strpos($html, '<iframe'),
            strpos($html, '<a class="detail-back-button"')
        );
        $this->assertStringContainsString('position: sticky;', $html);
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE commune (id TEXT PRIMARY KEY, nom TEXT)');
        $db->exec('CREATE TABLE type_probleme (code TEXT PRIMARY KEY, libelle TEXT)');
        $db->exec(
            'CREATE TABLE statut_probleme (
                code TEXT PRIMARY KEY,
                libelle TEXT,
                ordre INTEGER,
                est_final INTEGER
            )'
        );
        $db->exec('CREATE TABLE compte (id TEXT PRIMARY KEY, nom TEXT NOT NULL, prenom TEXT, utilisateur TEXT, telephone TEXT)');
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
        $db->exec(
            "CREATE TABLE commentaire (
                id TEXT PRIMARY KEY,
                probleme_id TEXT NOT NULL,
                auteur_id TEXT,
                texte TEXT NOT NULL,
                visibilite TEXT NOT NULL,
                date_creation INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER))
            )"
        );
        $db->exec(
            'CREATE TABLE piece_jointe (
                id TEXT PRIMARY KEY,
                signalement_id TEXT,
                chemin TEXT,
                mime_type TEXT,
                date_ajout INTEGER
            )'
        );
        $db->exec('CREATE TABLE signalement (id TEXT PRIMARY KEY, probleme_id TEXT, auteur_id TEXT, description TEXT, visibilite TEXT, date_creation INTEGER)');
        $db->exec("INSERT INTO commune VALUES ('private-commune-id', 'Antananarivo')");
        $db->exec("INSERT INTO type_probleme VALUES ('route', 'Route endommagée ou barrée')");
        $db->exec("INSERT INTO statut_probleme VALUES ('signale', 'Signalé', 1, 0)");
        $db->exec("INSERT INTO compte VALUES ('author-1', 'Martin', 'Aïcha', 'martin', NULL)");
        $db->exec(
            "INSERT INTO probleme VALUES (
                'private-problem-id', 'private-commune-id', 'route',
                'Nid-de-poule sur la route.', -18.8792, 47.5079,
                'signale', 1765140000, 1765140000
            )"
        );
        $db->exec(
            "INSERT INTO commentaire VALUES
                ('comment-1', 'private-problem-id', 'author-1', 'Commentaire récent', 'public', 1765141000),
                ('comment-2', 'private-problem-id', NULL, 'Commentaire ancien', 'public', 1765140000),
                ('comment-3', 'private-problem-id', 'author-1', 'Note interne', 'interne', 1765142000)"
        );

        return $db;
    }
}
