<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Controller\HomeController;
use flight\Engine;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

class HomeControllerTest extends TestCase
{
    public function testIndexRedirectsToProblemsList(): void
    {
        $response = $this->getMockBuilder(Response::class)->getMock();
        $response->expects($this->once())->method('clearBody')->willReturnSelf();
        $response->expects($this->once())->method('status')->with(302)->willReturnSelf();
        $response->expects($this->once())
            ->method('header')
            ->with('Location', '/urban-alert/problemes')
            ->willReturnSelf();
        $response->expects($this->once())->method('send');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['response'])
            ->getMock();
        $app->expects($this->once())->method('response')->willReturn($response);

        $config = new Config([
            'app' => [
                'base_url' => '/urban-alert/',
            ],
        ]);

        $controller = new HomeController($app, $config);
        $controller->index();
    }
}
