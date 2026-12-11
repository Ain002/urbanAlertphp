<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\ProblemeController;
use App\Controller\PostController;
use App\Controller\RoleTestController;
use App\Controller\SettingsController;
use App\Controller\SignalementController;
use App\Controller\AdminAccountController;
use App\Controller\AdminReferenceController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Controller\AuthController;

$router->group('', function (Router $router) use ($config) {
    $router->get('/parametres', [SettingsController::class, 'index']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/', [ProblemeController::class, 'index']);
        $router->get('/problemes', [ProblemeController::class, 'index']);
        $router->get('/problemes/@id:[A-Za-z0-9-]+/commentaires', [ProblemeController::class, 'comments']);
        $router->get('/problemes/@id:[A-Za-z0-9-]+/photo', [ProblemeController::class, 'photo']);
        $router->get('/problemes/@id:[A-Za-z0-9-]+', [ProblemeController::class, 'show']);
        $router->post('/problemes/commentaires', [ProblemeController::class, 'addComment']);
        $router->post('/problemes/@id:[A-Za-z0-9-]+/statut', [ProblemeController::class, 'changeStatus']);
        $router->post('/problemes/@id:[A-Za-z0-9-]+/interventions', [ProblemeController::class, 'assignIntervention']);

        $router->get('/connexion', [AuthController::class, 'loginForm']);
        $router->post('/connexion', [AuthController::class, 'login']);
        $router->get('/inscription', [AuthController::class, 'registerForm']);
        $router->post('/inscription', [AuthController::class, 'register']);
        $router->post('/deconnexion', [AuthController::class, 'logout']);
        $router->get('/espace-test/@role:[a-z]+', [RoleTestController::class, 'show']);
        $router->get('/admin/comptes', [AdminAccountController::class, 'index']);
        $router->get('/admin/comptes/nouveau', [AdminAccountController::class, 'newForm']);
        $router->post('/admin/comptes/nouveau', [AdminAccountController::class, 'create']);
        $router->get('/admin/comptes/@id:[A-Za-z0-9-]+/modifier', [AdminAccountController::class, 'editForm']);
        $router->post('/admin/comptes/@id:[A-Za-z0-9-]+/modifier', [AdminAccountController::class, 'update']);
        $router->get('/admin/@type:[a-z-]+', [AdminReferenceController::class, 'index']);
        $router->get('/admin/@type:[a-z-]+/nouveau', [AdminReferenceController::class, 'newForm']);
        $router->post('/admin/@type:[a-z-]+/nouveau', [AdminReferenceController::class, 'create']);
        $router->get(
            '/admin/@type:[a-z-]+/@key:[A-Za-z0-9_-]+/modifier',
            [AdminReferenceController::class, 'editForm']
        );
        $router->post(
            '/admin/@type:[a-z-]+/@key:[A-Za-z0-9_-]+/modifier',
            [AdminReferenceController::class, 'update']
        );
        $router->get('/signalement/nouveau', [SignalementController::class, 'newForm']);
        $router->post('/signalement/nouveau', [SignalementController::class, 'create']);

        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });

   
    }
}, [SecurityHeadersMiddleware::class]);
