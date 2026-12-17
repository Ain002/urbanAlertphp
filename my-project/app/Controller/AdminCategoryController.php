<?php

declare(strict_types=1);

namespace App\Controller;

use InvalidArgumentException;

final class AdminCategoryController extends BaseGrossisteController
{
    public function index(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $query = $this->app->request()->query->getData();
        $search = trim($this->stringValue($query, 'q'));
        $active = $this->stringValue($query, 'active');
        $error = '';
        if (strlen($search) > 100) {
            $search = '';
            $error = 'La recherche est limitée à 100 caractères.';
        }
        if (!in_array($active, ['', '0', '1'], true)) {
            $active = '';
            $error = 'Filtre d’état invalide.';
        }
        $page = filter_var($this->stringValue($query, 'page'), FILTER_VALIDATE_INT);
        $page = $page === false || $page === null || $page < 1 ? 1 : $page;
        $filters = ['q' => $search, 'active' => $active];
        $result = $this->grossiste->adminCategoryPage(
            $search,
            $active === '' ? null : $active === '1',
            $page
        );

        $this->renderPage('admin_categories', array_merge($result, [
            'title' => 'Catégories',
            'filters' => $filters,
            'pagination_query' => http_build_query($filters, '', '&', PHP_QUERY_RFC3986),
            'error' => $error,
        ]));
    }

    public function createForm(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->renderForm(null, ['active' => true]);
    }

    /**
     * @param string|int $id
     */
    public function editForm($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $categoryId = (int) $id;
        $category = $this->grossiste->adminCategory($categoryId);
        if ($category === null) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }

        $this->renderForm($categoryId, [
            'name' => (string) $category['nom'],
            'slug' => (string) $category['slug'],
            'parent_id' => (string) ($category['parent_id'] ?? ''),
            'active' => (int) $category['active'] === 1,
        ]);
    }

    public function create(): void
    {
        $this->save(null);
    }

    /**
     * @param string|int $id
     */
    public function update($id): void
    {
        $this->save((int) $id);
    }

    private function save(?int $categoryId): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $data = $this->postData();
        $this->checkCsrf($data);
        $form = [
            'name' => $this->stringValue($data, 'name'),
            'slug' => $this->stringValue($data, 'slug'),
            'parent_id' => $this->stringValue($data, 'parent_id'),
            'active' => $this->stringValue($data, 'active') === '1',
        ];
        try {
            $parentId = $form['parent_id'] === ''
                ? null
                : $this->submittedInteger($data, 'parent_id', 'catégorie parente');
            $this->grossiste->saveCategory(
                $categoryId,
                $form['name'],
                $form['slug'],
                $parentId,
                $form['active']
            );
        } catch (InvalidArgumentException $exception) {
            if ($categoryId !== null && $this->grossiste->adminCategory($categoryId) === null) {
                $this->app->halt(404, 'Catégorie introuvable.');
                return;
            }
            $this->renderForm($categoryId, $form, $exception->getMessage());
            return;
        }

        $this->flash($categoryId === null ? 'Catégorie créée.' : 'Catégorie mise à jour.');
        $this->app->redirect($this->path('/admin/categories'));
    }

    /**
     * @param array<string,mixed> $form
     */
    private function renderForm(?int $categoryId, array $form, string $error = ''): void
    {
        $this->renderPage('admin_category_form', [
            'title' => $categoryId === null ? 'Ajouter une catégorie' : 'Modifier une catégorie',
            'form' => $form,
            'categories' => $this->grossiste->adminCategories(),
            'category_id' => $categoryId,
            'form_action' => $this->path($categoryId === null
                ? '/admin/categories/ajouter'
                : '/admin/categories/' . $categoryId . '/modifier'),
            'error' => $error,
        ]);
    }
}
