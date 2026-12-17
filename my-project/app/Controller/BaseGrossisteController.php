<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\GrossisteService;
use App\Utils\Config;
use flight\Engine;
use flight\Session;
use InvalidArgumentException;

abstract class BaseGrossisteController
{
    /** @var Engine */
    protected $app;

    /** @var GrossisteService */
    protected $grossiste;

    /** @var Session */
    protected $session;

    /** @var Config */
    protected $config;

    public function __construct(
        Engine $app,
        GrossisteService $grossiste,
        Session $session,
        Config $config
    ) {
        $this->app = $app;
        $this->grossiste = $grossiste;
        $this->session = $session;
        $this->config = $config;
    }

    /**
     * @return array<string,mixed>|null
     */
    protected function currentUser(): ?array
    {
        $id = $this->session->get('grossiste_user_id');
        if (!is_numeric($id) || (int) $id < 1) {
            return null;
        }

        $user = $this->grossiste->user((int) $id);
        if ($user === null) {
            $this->session->clear();
        }

        return $user;
    }

    /**
     * @return array<string,mixed>|null
     */
    protected function requireUser(): ?array
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->flash('Connectez-vous pour accéder à cette page.');
            $this->app->redirect($this->path('/connexion'));
        }

        return $user;
    }

    /**
     * @param int[] $roles
     * @return array<string,mixed>|null
     */
    protected function requireRoles(array $roles, string $message): ?array
    {
        $user = $this->requireUser();
        if ($user !== null && !in_array((int) $user['role_id'], $roles, true)) {
            $this->app->halt(403, $message);
            return null;
        }

        return $user;
    }

    /**
     * @return array<string,mixed>|null
     */
    protected function requireClient(): ?array
    {
        return $this->requireRoles([2], 'Cette page est réservée aux clients.');
    }

    /**
     * @return array<string,mixed>|null
     */
    protected function requireAdmin(): ?array
    {
        return $this->requireRoles([1], 'Accès réservé à l’administration.');
    }

    /**
     * @return array<string,mixed>|null
     */
    protected function requireManager(): ?array
    {
        return $this->requireRoles([3], 'Accès réservé aux gestionnaires.');
    }

    /**
     * @return array<string,mixed>|null
     */
    protected function requireOrderManager(): ?array
    {
        return $this->requireRoles([1, 3], 'Accès réservé aux administrateurs et gestionnaires.');
    }

    /**
     * @param array<string,mixed> $data
     */
    protected function renderPage(string $template, array $data = []): void
    {
        $this->app->render($template, array_merge([
            'title' => 'Grossiste',
            'base_url' => $this->config->baseUrl(),
            'current_user' => $this->currentUser(),
            'csrf' => $this->csrfToken(),
            'cart_count' => 0,
            'cart_items' => [],
        ], $data, $this->takeFlash()));
    }

    protected function csrfToken(): string
    {
        $csrf = $this->session->get('grossiste_csrf');
        if (!is_string($csrf) || strlen($csrf) !== 64) {
            $csrf = bin2hex(random_bytes(32));
            $this->session->set('grossiste_csrf', $csrf);
        }

        return $csrf;
    }

    /**
     * @param array<string,mixed> $data
     */
    protected function checkCsrf(array $data): void
    {
        $submitted = $data['_csrf'] ?? null;
        $expected = $this->session->get('grossiste_csrf');
        if (!is_string($submitted) || !is_string($expected) || !hash_equals($expected, $submitted)) {
            $this->app->halt(403, 'Requête invalide. Rechargez la page et réessayez.');
        }
    }

    protected function path(string $path): string
    {
        return rtrim($this->config->baseUrl(), '/') . $path;
    }

    /**
     * @return array<string,mixed>
     */
    protected function postData(): array
    {
        return $this->app->request()->data->getData();
    }

    /**
     * @param array<string,mixed> $data
     */
    protected function stringValue(array $data, string $key): string
    {
        $value = $data[$key] ?? '';
        return is_string($value) || is_numeric($value) ? (string) $value : '';
    }

    /**
     * @param array<string,mixed> $data
     */
    protected function submittedInteger(array $data, string $key, string $label, int $minimum = 1): int
    {
        $value = filter_var($this->stringValue($data, $key), FILTER_VALIDATE_INT);
        if ($value === false || $value < $minimum) {
            throw new InvalidArgumentException('Valeur invalide pour ' . $label . '.');
        }

        return $value;
    }

    /**
     * @param array<string,mixed> $data
     */
    protected function submittedFloat(array $data, string $key, string $label): float
    {
        $value = filter_var($this->stringValue($data, $key), FILTER_VALIDATE_FLOAT);
        if ($value === false || !is_finite((float) $value)) {
            throw new InvalidArgumentException('Valeur invalide pour ' . $label . '.');
        }

        return (float) $value;
    }

    protected function flash(string $message, string $type = 'success'): void
    {
        $this->session->set('grossiste_flash', $message);
        $this->session->set('grossiste_flash_type', $type);
    }

    /**
     * @return array{flash:string,flash_type:string}
     */
    private function takeFlash(): array
    {
        $message = $this->session->get('grossiste_flash', '');
        $type = $this->session->get('grossiste_flash_type', 'success');
        $this->session->delete('grossiste_flash');
        $this->session->delete('grossiste_flash_type');

        return [
            'flash' => is_string($message) ? $message : '',
            'flash_type' => $type === 'error' ? 'error' : 'success',
        ];
    }
}
