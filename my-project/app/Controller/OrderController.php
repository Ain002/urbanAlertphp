<?php

declare(strict_types=1);

namespace App\Controller;

use InvalidArgumentException;

final class OrderController extends BaseGrossisteController
{
    public function clientIndex(): void
    {
        $client = $this->requireClient();
        if ($client === null) {
            return;
        }

        $this->renderOrders((int) $client['id'], false, '/mes-commandes', 'Mes commandes');
    }

    public function adminIndex(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->renderOrders(null, true, '/admin/commandes', 'Gestion des commandes');
    }

    public function managerIndex(): void
    {
        if ($this->requireManager() === null) {
            return;
        }

        $this->renderOrders(null, true, '/gestionnaire/commandes', 'Gestion des commandes');
    }

    /**
     * @param string|int $id
     */
    public function changeStatus($id): void
    {
        $user = $this->requireOrderManager();
        if ($user === null) {
            return;
        }

        $data = $this->postData();
        $this->checkCsrf($data);
        $returnPath = (int) $user['role_id'] === 3
            ? '/gestionnaire/commandes'
            : '/admin/commandes';
        try {
            $statusId = $this->submittedInteger($data, 'statut_id', 'statut');
            $this->grossiste->updateOrderStatus((int) $id, $statusId);
        } catch (InvalidArgumentException $exception) {
            $this->flash($exception->getMessage(), 'error');
            $this->app->redirect($this->path($returnPath));
            return;
        }

        $this->flash('Statut de commande mis à jour.');
        $this->app->redirect($this->path($returnPath));
    }

    private function renderOrders(?int $userId, bool $manageStatuses, string $path, string $title): void
    {
        $query = $this->app->request()->query->getData();
        $search = trim($this->stringValue($query, 'q'));
        $rawStatus = $this->stringValue($query, 'status_id');
        $statusId = null;
        $error = '';
        if (strlen($search) > 100) {
            $search = '';
            $error = 'La recherche est limitée à 100 caractères.';
        }
        if ($rawStatus !== '') {
            $candidate = filter_var($rawStatus, FILTER_VALIDATE_INT);
            $allowedIds = array_map('intval', array_column($this->grossiste->orderStatusOptions(), 'id'));
            if ($candidate === false || !in_array($candidate, $allowedIds, true)) {
                $rawStatus = '';
                $error = 'Filtre de statut invalide.';
            } else {
                $statusId = $candidate;
            }
        }
        $page = filter_var($this->stringValue($query, 'page'), FILTER_VALIDATE_INT);
        $page = $page === false || $page === null || $page < 1 ? 1 : $page;
        $filters = ['q' => $search, 'status_id' => $rawStatus];
        $result = $this->grossiste->orderPage($userId, $search, $statusId, $page, $manageStatuses);

        $this->renderPage('orders', array_merge($result, [
            'title' => $title,
            'filters' => $filters,
            'statuses' => $this->grossiste->orderStatusOptions(),
            'pagination_query' => http_build_query($filters, '', '&', PHP_QUERY_RFC3986),
            'order_path' => $path,
            'manage_statuses' => $manageStatuses,
            'error' => $error,
        ]));
    }
}
