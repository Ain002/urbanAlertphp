<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\GrossisteController;
use App\Controller\PostController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/', [GrossisteController::class, 'catalog']);
        $router->get('/connexion', [GrossisteController::class, 'login']);
        $router->post('/connexion', [GrossisteController::class, 'authenticate']);
        $router->get('/inscription', [GrossisteController::class, 'register']);
        $router->post('/inscription', [GrossisteController::class, 'createAccount']);
        $router->post('/deconnexion', [GrossisteController::class, 'logout']);
        $router->get('/mot-de-passe-oublie', [GrossisteController::class, 'forgotPassword']);
        $router->post('/mot-de-passe-oublie', [GrossisteController::class, 'sendPasswordReset']);
        $router->get('/reinitialiser/@token:[a-f0-9]{64}', [GrossisteController::class, 'resetPassword']);
        $router->post('/reinitialiser/@token:[a-f0-9]{64}', [GrossisteController::class, 'updatePassword']);
        $router->get('/mes-commandes', [GrossisteController::class, 'orders']);
        $router->post('/mes-commandes/@id:[0-9]+/annuler', [GrossisteController::class, 'cancelOrder']);
        $router->get('/panier', [GrossisteController::class, 'showCart']);
        $router->post('/panier/@id:[0-9]+', [GrossisteController::class, 'updateCart']);
        $router->post('/panier/confirmer', [GrossisteController::class, 'confirmCart']);
        $router->get('/admin/commandes', [GrossisteController::class, 'adminOrders']);
        $router->post('/admin/commandes/@id:[0-9]+/statut', [GrossisteController::class, 'changeOrderStatus']);
        $router->get('/admin/catalogue', [GrossisteController::class, 'adminCatalog']);
        $router->post('/admin/categories', [GrossisteController::class, 'createCategory']);
        $router->post('/admin/categories/@id:[0-9]+', [GrossisteController::class, 'updateCategory']);
        $router->post('/admin/produits', [GrossisteController::class, 'createProduct']);
        $router->post('/admin/produits/@id:[0-9]+', [GrossisteController::class, 'updateProduct']);
        $router->get('/admin/utilisateurs', [GrossisteController::class, 'adminUsers']);
        $router->post('/admin/utilisateurs', [GrossisteController::class, 'createManagedUser']);
        $router->post('/admin/utilisateurs/@id:[0-9]+', [GrossisteController::class, 'updateManagedUser']);

        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    } else {
        $router->get('/', [HomeController::class, 'index']);
    }
}, [SecurityHeadersMiddleware::class]);
