<?php

declare(strict_types=1);

namespace App\Controller;

use InvalidArgumentException;

final class AdminProductController extends BaseGrossisteController
{
    public function index(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $query = $this->app->request()->query->getData();
        $error = '';
        try {
            $filters = $this->filters($query);
        } catch (InvalidArgumentException $exception) {
            $filters = [
                'q' => '',
                'category_id' => '',
                'active' => '',
                'min_price' => '',
                'max_price' => '',
                'in_stock' => false,
                'page' => 1,
            ];
            $error = $exception->getMessage();
        }

        $pageData = $this->grossiste->adminProductPage(
            $filters['q'],
            $filters['category_id'] === '' ? null : (int) $filters['category_id'],
            $filters['active'] === '' ? null : $filters['active'] === '1',
            $filters['min_price'] === '' ? null : (float) $filters['min_price'],
            $filters['max_price'] === '' ? null : (float) $filters['max_price'],
            $filters['in_stock'],
            $filters['page']
        );
        $pagination = $filters;
        unset($pagination['page']);

        $this->renderPage('admin_products', array_merge($pageData, [
            'title' => 'Produits',
            'categories' => $this->grossiste->adminCategories(),
            'filters' => $filters,
            'pagination_query' => http_build_query($pagination, '', '&', PHP_QUERY_RFC3986),
            'error' => $error,
        ]));
    }

    public function createForm(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->renderForm(null, [
            'active' => true,
            'tax_rate' => '20',
            'stock' => '0',
            'minimum_quantity' => '1',
        ]);
    }

    /**
     * @param string|int $id
     */
    public function editForm($id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $productId = (int) $id;
        $product = $this->grossiste->adminProduct($productId);
        if ($product === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->renderForm($productId, [
            'reference' => (string) $product['reference'],
            'name' => (string) $product['nom'],
            'description' => (string) $product['description'],
            'category_id' => (string) $product['categorie_id'],
            'price' => (string) $product['prix_ht'],
            'tax_rate' => (string) $product['taux_tva'],
            'stock' => (string) $product['stock'],
            'minimum_quantity' => (string) $product['quantite_mini'],
            'active' => (int) $product['actif'] === 1,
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

    /**
     * @param array<string,mixed> $query
     * @return array{q:string,category_id:string,active:string,min_price:string,max_price:string,in_stock:bool,page:int}
     */
    private function filters(array $query): array
    {
        $search = trim($this->stringValue($query, 'q'));
        if (strlen($search) > 100) {
            throw new InvalidArgumentException('La recherche est limitée à 100 caractères.');
        }

        $categoryId = $this->stringValue($query, 'category_id');
        if ($categoryId !== '' && (!ctype_digit($categoryId) || (int) $categoryId < 1)) {
            throw new InvalidArgumentException('Catégorie invalide.');
        }
        $active = $this->stringValue($query, 'active');
        if (!in_array($active, ['', '0', '1'], true)) {
            throw new InvalidArgumentException('Filtre d’état invalide.');
        }
        $minPrice = $this->queryPrice($query['min_price'] ?? null, 'minimum');
        $maxPrice = $this->queryPrice($query['max_price'] ?? null, 'maximum');
        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            throw new InvalidArgumentException('Le prix minimum ne peut pas dépasser le prix maximum.');
        }

        return [
            'q' => $search,
            'category_id' => $categoryId,
            'active' => $active,
            'min_price' => $minPrice === null ? '' : (string) $minPrice,
            'max_price' => $maxPrice === null ? '' : (string) $maxPrice,
            'in_stock' => in_array($this->stringValue($query, 'in_stock'), ['1', 'true', 'on'], true),
            'page' => $this->pageNumber($query),
        ];
    }

    /**
     * @param mixed $value
     */
    private function queryPrice($value, string $label): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_scalar($value) || !is_numeric($value)) {
            throw new InvalidArgumentException('Prix ' . $label . ' invalide.');
        }
        $price = (float) $value;
        if ($price < 0 || !is_finite($price)) {
            throw new InvalidArgumentException('Prix ' . $label . ' invalide.');
        }

        return $price;
    }

    /**
     * @param array<string,mixed> $query
     */
    private function pageNumber(array $query): int
    {
        $page = filter_var($this->stringValue($query, 'page'), FILTER_VALIDATE_INT);
        return $page === false || $page === null || $page < 1 ? 1 : $page;
    }

    private function save(?int $productId): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $data = $this->postData();
        $this->checkCsrf($data);
        $form = [
            'reference' => $this->stringValue($data, 'reference'),
            'name' => $this->stringValue($data, 'name'),
            'description' => $this->stringValue($data, 'description'),
            'category_id' => $this->stringValue($data, 'category_id'),
            'price' => $this->stringValue($data, 'price'),
            'tax_rate' => $this->stringValue($data, 'tax_rate'),
            'stock' => $this->stringValue($data, 'stock'),
            'minimum_quantity' => $this->stringValue($data, 'minimum_quantity'),
            'active' => $this->stringValue($data, 'active') === '1',
        ];
        try {
            $this->grossiste->saveProduct(
                $productId,
                $form['reference'],
                $form['name'],
                $form['description'],
                $this->submittedInteger($data, 'category_id', 'catégorie'),
                $this->submittedFloat($data, 'price', 'prix HT'),
                $this->submittedFloat($data, 'tax_rate', 'TVA'),
                $this->submittedInteger($data, 'stock', 'stock', 0),
                $this->submittedInteger($data, 'minimum_quantity', 'quantité minimale'),
                $form['active']
            );
        } catch (InvalidArgumentException $exception) {
            if ($productId !== null && $this->grossiste->adminProduct($productId) === null) {
                $this->app->halt(404, 'Produit introuvable.');
                return;
            }
            $this->renderForm($productId, $form, $exception->getMessage());
            return;
        }

        $this->flash($productId === null ? 'Produit créé.' : 'Produit mis à jour.');
        $this->app->redirect($this->path('/admin/produits'));
    }

    /**
     * @param array<string,mixed> $form
     */
    private function renderForm(?int $productId, array $form, string $error = ''): void
    {
        $this->renderPage('admin_product_form', [
            'title' => $productId === null ? 'Ajouter un produit' : 'Modifier un produit',
            'form' => $form,
            'categories' => $this->grossiste->adminCategories(),
            'product_id' => $productId,
            'form_action' => $this->path($productId === null
                ? '/admin/produits/ajouter'
                : '/admin/produits/' . $productId . '/modifier'),
            'error' => $error,
        ]);
    }
}
