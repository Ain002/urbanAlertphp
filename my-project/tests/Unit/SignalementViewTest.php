<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Commune;
use App\Model\TypeProbleme;
use flight\database\SimplePdo;
use flight\template\View;
use PHPUnit\Framework\TestCase;

class SignalementViewTest extends TestCase
{
    public function testNewSignalementViewUsesStyledFormLayout(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $commune = (new Commune($db))->copyFrom([
            'id' => 'commune-1',
            'nom' => 'Antananarivo',
        ]);
        $type = (new TypeProbleme($db))->copyFrom([
            'code' => 'route',
            'libelle' => 'Route endommagée',
            'pu_mga' => 125000.5,
        ]);
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set([
            'base_url' => '/urban-alert/',
            'csp_nonce' => 'test-nonce',
        ]);

        $html = $view->fetch('signalement/new', [
            'csrfToken' => 'test-csrf-token',
            'communes' => [$commune],
            'typesProblemes' => [$type],
            'values' => ['type_probleme_codes' => ['route']],
            'error' => null,
            'success' => null,
        ]);

        $this->assertStringContainsString('class="card signalement-form"', $html);
        $this->assertStringContainsString('action="/urban-alert/signalement/nouveau"', $html);
        $this->assertStringContainsString('value="commune-1"', $html);
        $this->assertStringContainsString('name="type_probleme_codes[]" multiple required', $html);
        $this->assertStringContainsString('value="route" selected', $html);
        $this->assertStringContainsString('PU : 125 000,50 MGA', $html);
        $this->assertStringContainsString('id="locate-me"', $html);
        $this->assertStringContainsString('name="latitude"', $html);
        $this->assertStringContainsString('name="longitude"', $html);
        $this->assertStringContainsString('id="description"', $html);
        $this->assertStringContainsString('name="photo"', $html);
    }
}
