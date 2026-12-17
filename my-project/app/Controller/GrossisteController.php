<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\GrossisteService;
use InvalidArgumentException;

class GrossisteController extends BaseGrossisteController
{
    public function catalog(): void
    {
        $user = $this->currentUser();
        if ($user !== null && (int) $user['role_id'] === 1) {
            $this->app->redirect($this->path('/admin/produits'));
            return;
        }
        if ($user !== null && (int) $user['role_id'] === 3) {
            $this->app->redirect($this->path('/gestionnaire'));
            return;
        }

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
        $user = $this->currentUser();
        if ($user !== null) {
            $this->app->redirect($this->roleHomePath((int) $user['role_id']));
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
        $this->app->redirect($this->roleHomePath((int) $user['role_id']));
    }

    public function register(): void
    {
        $user = $this->currentUser();
        if ($user !== null) {
            $this->app->redirect($this->roleHomePath((int) $user['role_id']));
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

    /**
     * @param array<string,mixed> $data
     */
    private function render(string $page, array $data = []): void
    {
        $this->renderPage('grossiste', array_merge([
            'view' => $page,
            'cart_count' => array_sum($this->cart()),
            'cart_items' => $this->cart(),
        ], $data));
    }

    private function roleHomePath(int $roleId): string
    {
        if ($roleId === 1) {
            return $this->path('/admin/produits');
        }
        if ($roleId === 3) {
            return $this->path('/gestionnaire');
        }

        return $this->path('/');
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
