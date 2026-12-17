<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\AdminCategoryController;
use App\Controller\AdminProductController;
use App\Controller\AdminUserController;
use App\Controller\GrossisteController;
use App\Controller\ManagerController;
use App\Controller\OrderController;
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
        $router->get('/mes-commandes', [OrderController::class, 'clientIndex']);
        $router->post('/mes-commandes/@id:[0-9]+/annuler', [GrossisteController::class, 'cancelOrder']);
        $router->get('/panier', [GrossisteController::class, 'showCart']);
        $router->post('/panier/@id:[0-9]+', [GrossisteController::class, 'updateCart']);
        $router->post('/panier/confirmer', [GrossisteController::class, 'confirmCart']);
        $router->get('/admin/commandes', [OrderController::class, 'adminIndex']);
        $router->post('/admin/commandes/@id:[0-9]+/statut', [OrderController::class, 'changeStatus']);
        $router->get('/admin/produits', [AdminProductController::class, 'index']);
        $router->get('/admin/produits/ajouter', [AdminProductController::class, 'createForm']);
        $router->post('/admin/produits/ajouter', [AdminProductController::class, 'create']);
        $router->get('/admin/produits/@id:[0-9]+/modifier', [AdminProductController::class, 'editForm']);
        $router->post('/admin/produits/@id:[0-9]+/modifier', [AdminProductController::class, 'update']);
        $router->get('/admin/categories', [AdminCategoryController::class, 'index']);
        $router->get('/admin/categories/ajouter', [AdminCategoryController::class, 'createForm']);
        $router->post('/admin/categories/ajouter', [AdminCategoryController::class, 'create']);
        $router->get('/admin/categories/@id:[0-9]+/modifier', [AdminCategoryController::class, 'editForm']);
        $router->post('/admin/categories/@id:[0-9]+/modifier', [AdminCategoryController::class, 'update']);
        $router->get('/admin/utilisateurs', [AdminUserController::class, 'index']);
        $router->get('/admin/utilisateurs/ajouter', [AdminUserController::class, 'createForm']);
        $router->post('/admin/utilisateurs/ajouter', [AdminUserController::class, 'create']);
        $router->get('/admin/utilisateurs/@id:[0-9]+/modifier', [AdminUserController::class, 'editForm']);
        $router->post('/admin/utilisateurs/@id:[0-9]+/modifier', [AdminUserController::class, 'update']);

        $router->get('/gestionnaire', [ManagerController::class, 'dashboard']);
        $router->get('/gestionnaire/commandes', [OrderController::class, 'managerIndex']);
        $router->post('/gestionnaire/commandes/@id:[0-9]+/statut', [OrderController::class, 'changeStatus']);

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
