<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\GrossisteService;
use App\Utils\Config;
use flight\Engine;
use flight\Session;
use InvalidArgumentException;

class GrossisteController
{
    /** @var Engine */
    private $app;

    /** @var GrossisteService */
    private $grossiste;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    /**
     * @param Engine $app
     */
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

    public function catalog(): void
    {
        try {
            $catalog = $this->catalogData($this->app->request()->query->getData());
        } catch (InvalidArgumentException $exception) {
            $catalog = $this->catalogData([]);
            $catalog['error'] = $exception->getMessage();
        }

        $this->render('catalog', $catalog);
    }

    public function login(): void
    {
        if ($this->currentUser() !== null) {
            $this->app->redirect($this->path('/'));
            return;
        }

        $this->render('login');
    }

    public function authenticate(): void
    {
        $data = $this->postData();
        $this->checkCsrf($data);
        $user = $this->grossiste->authenticate(
            $this->stringValue($data, 'email'),
            $this->stringValue($data, 'password')
        );

        if ($user === null) {
            $this->render('login', [
                'error' => 'Adresse e-mail ou mot de passe incorrect.',
                'old' => ['email' => $this->stringValue($data, 'email')],
            ]);
            return;
        }

        $this->session->regenerate(true);
        $this->session->set('grossiste_user_id', (int) $user['id']);
        $this->flash('Connexion réussie.');
        $this->app->redirect($this->path('/'));
    }

    public function register(): void
    {
        if ($this->currentUser() !== null) {
            $this->app->redirect($this->path('/'));
            return;
        }

        $this->render('register');
    }

    public function createAccount(): void
    {
        $data = $this->postData();
        $this->checkCsrf($data);
        $old = [
            'name' => $this->stringValue($data, 'name'),
            'email' => $this->stringValue($data, 'email'),
        ];

        try {
            $this->grossiste->register(
                $old['name'],
                $old['email'],
                $this->stringValue($data, 'password')
            );
        } catch (InvalidArgumentException $exception) {
            $this->render('register', ['error' => $exception->getMessage(), 'old' => $old]);
            return;
        }

        $this->flash('Votre compte client a été créé. Vous pouvez maintenant vous connecter.');
        $this->app->redirect($this->path('/connexion'));
    }

    public function logout(): void
    {
        $this->checkCsrf($this->postData());
        $this->session->clear();
        $this->session->regenerate(true);
        $this->flash('Vous êtes déconnecté.');
        $this->app->redirect($this->path('/'));
    }

    public function forgotPassword(): void
    {
        $this->render('forgot');
    }

    public function sendPasswordReset(): void
    {
        $data = $this->postData();
        $this->checkCsrf($data);
        $email = $this->stringValue($data, 'email');
        $token = $this->grossiste->createPasswordResetToken($email);

        if ($token !== null) {
            $baseUrl = rtrim((string) $this->config->get('app.url', ''), '/');
            $resetPath = rtrim($this->config->baseUrl(), '/') . '/reinitialiser/' . $token;
            if ($baseUrl === '' || filter_var($baseUrl, FILTER_VALIDATE_URL) === false) {
                error_log('Password reset email not sent: configure APP_URL with the public application URL.');
            } elseif (!mail(
                $email,
                'Réinitialisation de votre mot de passe',
                "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable une heure) :\n"
                . $baseUrl . $resetPath
            )) {
                error_log('Password reset email delivery failed.');
            }
        }

        $this->render('forgot', [
            'success' => 'Si cette adresse correspond à un compte, un lien de réinitialisation lui a été envoyé.',
        ]);
    }

    /**
     * @param string $token
     */
    public function resetPassword(string $token): void
    {
        $this->render('reset', ['token' => $token]);
    }

    /**
     * @param string $token
     */
    public function updatePassword(string $token): void
    {
        $data = $this->postData();
        $this->checkCsrf($data);
        try {
            if (!$this->grossiste->resetPassword($token, $this->stringValue($data, 'password'))) {
                $this->render('reset', [
                    'token' => $token,
                    'error' => 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.',
                ]);
                return;
            }
        } catch (InvalidArgumentException $exception) {
            $this->render('reset', [
                'token' => $token,
                'error' => $exception->getMessage(),
            ]);
            return;
        }

        $this->flash('Mot de passe modifié. Vous pouvez vous connecter.');
        $this->app->redirect($this->path('/connexion'));
    }

    public function orders(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }
        if ((int) $user['role_id'] === 1) {
            $this->app->redirect($this->path('/admin/commandes'));
            return;
        }

        $this->render('orders', ['orders' => $this->grossiste->orders((int) $user['id'])]);
    }

    /**
     * @param string|int $id
     */
    public function cancelOrder($id): void
    {
        $client = $this->requireClient();
        if ($client === null) {
            return;
        }

        $data = $this->postData();
        $this->checkCsrf($data);
        try {
            $this->grossiste->cancelOrder((int) $id, (int) $client['id']);
        } catch (InvalidArgumentException $exception) {
            $this->flash($exception->getMessage(), 'error');
            $this->app->redirect($this->path('/mes-commandes'));
            return;
        }

        $this->flash('Commande annulée.');
        $this->app->redirect($this->path('/mes-commandes'));
    }

    public function showCart(): void
    {
        if ($this->requireClient() === null) {
            return;
        }

        $cart = $this->cart();
        $contents = $this->grossiste->cartContents($cart);
        if ($contents['unavailable'] !== []) {
            foreach ($contents['unavailable'] as $productId) {
                unset($cart[$productId]);
            }
            $this->session->set('grossiste_cart', $cart);
            $this->flash('Les produits indisponibles ont été retirés de votre panier.', 'error');
            $contents = $this->grossiste->cartContents($cart);
        }

        $this->render('cart', $contents);
    }

    /**
     * @param string|int $id
     */
    public function updateCart($id): void
    {
        if ($this->requireClient() === null) {
            return;
        }

        $data = $this->postData();
        $this->checkCsrf($data);
        $productId = (int) $id;
        $delta = filter_var($this->stringValue($data, 'delta'), FILTER_VALIDATE_INT);
        $cart = $this->cart();

        try {
            if ($delta !== 1 && $delta !== -1) {
                throw new InvalidArgumentException('Modification du panier invalide.');
            }
            $quantity = $cart[$productId] ?? 0;
            if ($delta === 1) {
                $product = $this->grossiste->product($productId);
                if ($product === null) {
                    throw new InvalidArgumentException('Ce produit n’est plus disponible.');
                }
                if ($quantity >= (int) $product['stock']) {
                    throw new InvalidArgumentException('La quantité demandée dépasse le stock disponible.');
                }
                $cart[$productId] = $quantity + 1;
            } elseif ($quantity <= 1) {
                unset($cart[$productId]);
            } else {
                $cart[$productId] = $quantity - 1;
            }
            $this->session->set('grossiste_cart', $cart);
            $this->flash('Panier mis à jour.');
        } catch (InvalidArgumentException $exception) {
            $this->flash($exception->getMessage(), 'error');
        }

        $destination = $this->stringValue($data, 'return_to') === 'cart' ? '/panier' : '/';
        $this->app->redirect($this->path($destination));
    }

    public function confirmCart(): void
    {
        $user = $this->requireClient();
        if ($user === null) {
            return;
        }

        $data = $this->postData();
        $this->checkCsrf($data);
        $cart = $this->cart();
        try {
            $reference = $this->grossiste->placeOrder(
                (int) $user['id'],
                $cart,
                $this->stringValue($data, 'note')
            );
        } catch (InvalidArgumentException $exception) {
            $this->flash($exception->getMessage(), 'error');
            $this->app->redirect($this->path('/panier'));
            return;
        }

        $this->session->delete('grossiste_cart');
        $this->flash('Commande ' . $reference . ' enregistrée.');
        $this->app->redirect($this->path('/mes-commandes'));
    }

    public function adminOrders(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->render('admin_orders', ['orders' => $this->grossiste->adminOrders()]);
    }

    public function adminCatalog(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $tab = $this->stringValue($this->app->request()->query->getData(), 'tab');
        if (!in_array($tab, ['products', 'categories'], true)) {
            $tab = 'products';
        }

        $this->render('admin_catalog', $this->adminCatalogData($tab));
    }

    public function createCategory(): void
    {
        $this->persistCategory(null);
    }

    /**
     * @param string|int $id
     */
    public function updateCategory($id): void
    {
        $this->persistCategory((int) $id);
    }

    public function createProduct(): void
    {
        $this->persistProduct(null);
    }

    /**
     * @param string|int $id
     */
    public function updateProduct($id): void
    {
        $this->persistProduct((int) $id);
    }

    public function adminUsers(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->render('admin_users', $this->adminUsersData());
    }

    public function createManagedUser(): void
    {
        $admin = $this->requireAdmin();
        if ($admin === null) {
            return;
        }

        $data = $this->postData();
        $this->checkCsrf($data);
        $form = [
            'name' => $this->stringValue($data, 'name'),
            'email' => $this->stringValue($data, 'email'),
            'role_id' => $this->stringValue($data, 'role_id'),
        ];
        try {
            $this->grossiste->createManagedUser(
                $form['name'],
                $form['email'],
                $this->stringValue($data, 'password'),
                $this->submittedInteger($data, 'role_id', 'rôle')
            );
        } catch (InvalidArgumentException $exception) {
            $this->render('admin_users', array_merge(
                $this->adminUsersData(),
                ['error' => $exception->getMessage(), 'user_form' => $form]
            ));
            return;
        }

        $this->flash('Utilisateur créé.');
        $this->app->redirect($this->path('/admin/utilisateurs'));
    }

    /**
     * @param string|int $id
     */
    public function updateManagedUser($id): void
    {
        $admin = $this->requireAdmin();
        if ($admin === null) {
            return;
        }

        $data = $this->postData();
        $this->checkCsrf($data);
        $userId = (int) $id;
        $form = [
            'id' => $userId,
            'name' => $this->stringValue($data, 'name'),
            'email' => $this->stringValue($data, 'email'),
            'role_id' => $this->stringValue($data, 'role_id'),
            'active' => $this->stringValue($data, 'active') === '1',
        ];
        try {
            $this->grossiste->updateManagedUser(
                $userId,
                (int) $admin['id'],
                $form['name'],
                $form['email'],
                $this->submittedInteger($data, 'role_id', 'rôle'),
                $form['active'],
                $this->stringValue($data, 'password')
            );
        } catch (InvalidArgumentException $exception) {
            $this->render('admin_users', array_merge(
                $this->adminUsersData(),
                ['error' => $exception->getMessage(), 'user_form' => $form]
            ));
            return;
        }

        $this->flash('Utilisateur mis à jour.');
        $this->app->redirect($this->path('/admin/utilisateurs'));
    }

    /**
     * @param string|int $id
     */
    public function changeOrderStatus($id): void
    {
        $admin = $this->requireAdmin();
        if ($admin === null) {
            return;
        }

        $data = $this->postData();
        $this->checkCsrf($data);
        try {
            $statusId = filter_var($this->stringValue($data, 'statut_id'), FILTER_VALIDATE_INT);
            if ($statusId === false || $statusId < 1) {
                throw new InvalidArgumentException('Statut de commande invalide.');
            }
            $this->grossiste->updateOrderStatus((int) $id, $statusId);
        } catch (InvalidArgumentException $exception) {
            $this->render('admin_orders', [
                'orders' => $this->grossiste->adminOrders(),
                'error' => $exception->getMessage(),
            ]);
            return;
        }

        $this->flash('Statut de commande mis à jour.');
        $this->app->redirect($this->path('/admin/commandes'));
    }

    private function persistCategory(?int $categoryId): void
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
            $this->render('admin_catalog', array_merge(
                $this->adminCatalogData('categories'),
                ['error' => $exception->getMessage(), 'category_form' => $form]
            ));
            return;
        }

        $this->flash($categoryId === null ? 'Catégorie créée.' : 'Catégorie mise à jour.');
        $this->app->redirect($this->path('/admin/catalogue?tab=categories'));
    }

    private function persistProduct(?int $productId): void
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
            $this->render('admin_catalog', array_merge(
                $this->adminCatalogData('products'),
                ['error' => $exception->getMessage(), 'product_form' => $form]
            ));
            return;
        }

        $this->flash($productId === null ? 'Produit créé.' : 'Produit mis à jour.');
        $this->app->redirect($this->path('/admin/catalogue?tab=products'));
    }

    /**
     * @return array<string,mixed>
     */
    private function adminCatalogData(string $tab): array
    {
        return [
            'categories' => $this->grossiste->adminCategories(),
            'products' => $this->grossiste->adminProducts(),
            'admin_tab' => $tab,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function adminUsersData(): array
    {
        return [
            'users' => $this->grossiste->adminUsers(),
            'roles' => $this->grossiste->adminRoles(),
        ];
    }

    /**
     * @param array<string,mixed> $data
     */
    private function submittedInteger(array $data, string $key, string $label, int $minimum = 1): int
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
    private function submittedFloat(array $data, string $key, string $label): float
    {
        $value = filter_var($this->stringValue($data, $key), FILTER_VALIDATE_FLOAT);
        if ($value === false || !is_finite((float) $value)) {
            throw new InvalidArgumentException('Valeur invalide pour ' . $label . '.');
        }

        return (float) $value;
    }

    /**
     * @param array<string,mixed> $data
     */
    private function checkCsrf(array $data): void
    {
        $submitted = $data['_csrf'] ?? null;
        $expected = $this->session->get('grossiste_csrf');
        if (!is_string($submitted) || !is_string($expected) || !hash_equals($expected, $submitted)) {
            $this->app->halt(403, 'Requête invalide. Rechargez la page et réessayez.');
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    private function currentUser(): ?array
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
    private function requireUser(): ?array
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->flash('Connectez-vous pour accéder à cette page.');
            $this->app->redirect($this->path('/connexion'));
        }

        return $user;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function requireClient(): ?array
    {
        $user = $this->requireUser();
        if ($user !== null && (int) $user['role_id'] !== 2) {
            $this->app->halt(403, 'Cette page est réservée aux clients.');
            return null;
        }

        return $user;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function requireAdmin(): ?array
    {
        $user = $this->requireUser();
        if ($user !== null && (int) $user['role_id'] !== 1) {
            $this->app->halt(403, 'Accès réservé à l’administration.');
            return null;
        }

        return $user;
    }

    /**
     * @param array<string,mixed> $data
     */
    private function render(string $page, array $data = []): void
    {
        $csrf = $this->session->get('grossiste_csrf');
        if (!is_string($csrf) || strlen($csrf) !== 64) {
            $csrf = bin2hex(random_bytes(32));
            $this->session->set('grossiste_csrf', $csrf);
        }

        $this->app->render('grossiste', array_merge([
            'view' => $page,
            'title' => 'Grossiste',
            'base_url' => $this->config->baseUrl(),
            'current_user' => $this->currentUser(),
            'csrf' => $csrf,
            'cart_count' => array_sum($this->cart()),
            'cart_items' => $this->cart(),
        ], $data, $this->takeFlash()));
    }

    private function path(string $path): string
    {
        return rtrim($this->config->baseUrl(), '/') . $path;
    }

    /**
     * @return array<string,mixed>
     */
    private function postData(): array
    {
        return $this->app->request()->data->getData();
    }

    /**
     * @param array<string,mixed> $data
     */
    private function stringValue(array $data, string $key): string
    {
        $value = $data[$key] ?? '';
        return is_string($value) || is_numeric($value) ? (string) $value : '';
    }

    private function flash(string $message, string $type = 'success'): void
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

    /**
     * @param array<string,mixed> $query
     * @return array<string,mixed>
     */
    private function catalogData(array $query): array
    {
        $search = trim($this->stringValue($query, 'q'));
        if (strlen($search) > 100) {
            throw new InvalidArgumentException('La recherche est limitée à 100 caractères.');
        }

        $categoryId = null;
        $rawCategory = $this->stringValue($query, 'category_id');
        if ($rawCategory !== '') {
            $categoryId = filter_var($rawCategory, FILTER_VALIDATE_INT);
            if ($categoryId === false || $categoryId < 1) {
                throw new InvalidArgumentException('Catégorie invalide.');
            }
        }

        $minPrice = $this->queryPrice($query['min_price'] ?? null, 'minimum');
        $maxPrice = $this->queryPrice($query['max_price'] ?? null, 'maximum');
        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            throw new InvalidArgumentException('Le prix minimum ne peut pas dépasser le prix maximum.');
        }

        $inStock = in_array($this->stringValue($query, 'in_stock'), ['1', 'true', 'on'], true);
        $page = filter_var($this->stringValue($query, 'page'), FILTER_VALIDATE_INT);
        if ($page === false || $page === null || $page < 1) {
            $page = 1;
        }

        $result = $this->grossiste->catalog($search, $categoryId, $minPrice, $maxPrice, $inStock, $page);
        $filters = [
            'q' => $search,
            'category_id' => $categoryId ?? '',
            'min_price' => $minPrice === null ? '' : (string) $minPrice,
            'max_price' => $maxPrice === null ? '' : (string) $maxPrice,
            'in_stock' => $inStock,
        ];
        $paginationParameters = [];
        foreach (['q', 'category_id', 'min_price', 'max_price'] as $key) {
            if ($filters[$key] !== '') {
                $paginationParameters[$key] = $filters[$key];
            }
        }
        if ($inStock) {
            $paginationParameters['in_stock'] = '1';
        }

        return [
            'products' => $result['products'],
            'categories' => $this->grossiste->productCategories(),
            'filters' => $filters,
            'total_products' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'pagination_query' => http_build_query($paginationParameters, '', '&', PHP_QUERY_RFC3986),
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
     * @return array<int,int>
     */
    private function cart(): array
    {
        $stored = $this->session->get('grossiste_cart', []);
        if (!is_array($stored)) {
            return [];
        }

        $cart = [];
        foreach ($stored as $productId => $quantity) {
            if (!is_numeric($productId) || !is_numeric($quantity)) {
                continue;
            }
            $id = (int) $productId;
            $amount = (int) $quantity;
            if ($id > 0 && $amount > 0) {
                $cart[$id] = $amount;
            }
        }

        return $cart;
    }
}
