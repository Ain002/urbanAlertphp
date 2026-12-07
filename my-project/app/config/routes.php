<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\ProblemeController;
use App\Controller\PostController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/problemes', [ProblemeController::class, 'index']);
        $router->get('/problemes/@id:[a-fA-F0-9]+', [ProblemeController::class, 'show']);
        $router->post('/problemes/commentaires', [ProblemeController::class, 'addComment']);
    }
}, [SecurityHeadersMiddleware::class]);
