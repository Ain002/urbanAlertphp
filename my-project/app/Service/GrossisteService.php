<?php

declare(strict_types=1);

namespace App\Service;

use flight\database\SimplePdo;
use InvalidArgumentException;
use PDO;
use Throwable;

class GrossisteService
{
    private const ADMIN_ORDER_TRANSITIONS = [
        'en_attente' => ['confirmee', 'expediee'],
        'expediee' => ['confirmee'],
    ];

    private const CLIENT_CANCELLABLE_ORDER_STATUSES = ['en_attente', 'expediee'];

    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function products(): array
    {
        return $this->db->runQuery(
            'SELECT produits.id, reference, nom, description, prix_ht, taux_tva, stock,
                    quantite_mini, categorie_id, categories.nom AS categorie_nom
             FROM produits LEFT JOIN categories ON categories.id = produits.categorie_id
             WHERE produits.actif = 1 ORDER BY produits.nom'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{products:array<int,array<string,mixed>>,total:int,page:int,pages:int}
     */
    public function adminProductPage(
        string $search,
        ?int $categoryId,
        ?bool $active,
        ?float $minPrice,
        ?float $maxPrice,
        bool $inStock,
        int $page
    ): array {
        $where = [];
        $parameters = [];
        if ($search !== '') {
            $where[] = '(produits.nom LIKE ? OR produits.reference LIKE ?)';
            $parameters[] = '%' . $search . '%';
            $parameters[] = '%' . $search . '%';
        }
        if ($categoryId !== null) {
            $where[] = 'produits.categorie_id = ?';
            $parameters[] = $categoryId;
        }
        if ($active !== null) {
            $where[] = 'produits.actif = ?';
            $parameters[] = $active ? 1 : 0;
        }
        if ($minPrice !== null) {
            $where[] = 'produits.prix_ht >= ?';
            $parameters[] = $minPrice;
        }
        if ($maxPrice !== null) {
            $where[] = 'produits.prix_ht <= ?';
            $parameters[] = $maxPrice;
        }
        if ($inStock) {
            $where[] = 'produits.stock > 0';
        }
        $whereSql = $where === [] ? '1 = 1' : implode(' AND ', $where);
        $total = (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM produits WHERE ' . $whereSql,
            $parameters
        )->fetchColumn();
        $perPage = 8;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $products = $this->db->runQuery(
            'SELECT produits.id, produits.reference, produits.nom, produits.description,
                    produits.categorie_id, categories.nom AS categorie_nom,
                    produits.prix_ht, produits.taux_tva, produits.stock,
                    produits.quantite_mini, produits.actif
             FROM produits LEFT JOIN categories ON categories.id = produits.categorie_id
             WHERE ' . $whereSql . '
             ORDER BY produits.nom, produits.id
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $parameters
        )->fetchAll(PDO::FETCH_ASSOC);

        return ['products' => $products, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function adminProduct(int $productId): ?array
    {
        $product = $this->db->runQuery(
            'SELECT produits.id, produits.reference, produits.nom, produits.description,
                    produits.categorie_id, produits.prix_ht, produits.taux_tva,
                    produits.stock, produits.quantite_mini, produits.actif
             FROM produits WHERE produits.id = ?',
            [$productId]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($product) ? $product : null;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function productCategories(): array
    {
        return $this->db->runQuery(
            'SELECT id, nom FROM categories WHERE active = 1 ORDER BY nom'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{users:array<int,array<string,mixed>>,total:int,page:int,pages:int}
     */
    public function adminUserPage(string $search, ?int $roleId, ?bool $active, int $page): array
    {
        $where = [];
        $parameters = [];
        if ($search !== '') {
            $where[] = '(utilisateurs.nom LIKE ? OR utilisateurs.email LIKE ?)';
            $parameters[] = '%' . $search . '%';
            $parameters[] = '%' . $search . '%';
        }
        if ($roleId !== null) {
            $where[] = 'utilisateurs.role_id = ?';
            $parameters[] = $roleId;
        }
        if ($active !== null) {
            $where[] = 'utilisateurs.actif = ?';
            $parameters[] = $active ? 1 : 0;
        }
        $whereSql = $where === [] ? '1 = 1' : implode(' AND ', $where);
        $total = (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM utilisateurs WHERE ' . $whereSql,
            $parameters
        )->fetchColumn();
        $perPage = 8;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $users = $this->db->runQuery(
            'SELECT utilisateurs.id, utilisateurs.nom, utilisateurs.email, utilisateurs.role_id,
                    roles.libelle AS role_libelle, utilisateurs.email_verifie, utilisateurs.actif
             FROM utilisateurs JOIN roles ON roles.id = utilisateurs.role_id
             WHERE ' . $whereSql . '
             ORDER BY utilisateurs.id
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $parameters
        )->fetchAll(PDO::FETCH_ASSOC);

        return ['users' => $users, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function adminUser(int $userId): ?array
    {
        $user = $this->db->runQuery(
            'SELECT utilisateurs.id, utilisateurs.nom, utilisateurs.email, utilisateurs.role_id,
                    utilisateurs.email_verifie, utilisateurs.actif
             FROM utilisateurs WHERE utilisateurs.id = ?',
            [$userId]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($user) ? $user : null;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function adminCategories(): array
    {
        return $this->db->runQuery(
            'SELECT id, nom, slug, parent_id, active FROM categories ORDER BY nom, id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{categories:array<int,array<string,mixed>>,total:int,page:int,pages:int}
     */
    public function adminCategoryPage(string $search, ?bool $active, int $page): array
    {
        $where = [];
        $parameters = [];
        if ($search !== '') {
            $where[] = '(categories.nom LIKE ? OR categories.slug LIKE ?)';
            $parameters[] = '%' . $search . '%';
            $parameters[] = '%' . $search . '%';
        }
        if ($active !== null) {
            $where[] = 'categories.active = ?';
            $parameters[] = $active ? 1 : 0;
        }
        $whereSql = $where === [] ? '1 = 1' : implode(' AND ', $where);
        $total = (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM categories WHERE ' . $whereSql,
            $parameters
        )->fetchColumn();
        $perPage = 8;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $categories = $this->db->runQuery(
            'SELECT categories.id, categories.nom, categories.slug, categories.parent_id,
                    categories.active, parent.nom AS parent_nom,
                    COUNT(produits.id) AS product_count
             FROM categories
             LEFT JOIN categories AS parent ON parent.id = categories.parent_id
             LEFT JOIN produits ON produits.categorie_id = categories.id
             WHERE ' . $whereSql . '
             GROUP BY categories.id
             ORDER BY categories.nom, categories.id
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $parameters
        )->fetchAll(PDO::FETCH_ASSOC);

        return ['categories' => $categories, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function adminCategory(int $categoryId): ?array
    {
        $category = $this->db->runQuery(
            'SELECT id, nom, slug, parent_id, active FROM categories WHERE id = ?',
            [$categoryId]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($category) ? $category : null;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function adminProducts(): array
    {
        return $this->db->runQuery(
            'SELECT produits.id, produits.reference, produits.nom, produits.description,
                    produits.categorie_id, categories.nom AS categorie_nom,
                    produits.prix_ht, produits.taux_tva, produits.stock,
                    produits.quantite_mini, produits.actif
             FROM produits LEFT JOIN categories ON categories.id = produits.categorie_id
             ORDER BY produits.nom, produits.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveCategory(
        ?int $categoryId,
        string $name,
        string $slug,
        ?int $parentId,
        bool $active
    ): void
    {
        $name = trim($name);
        $slug = strtolower(trim($slug));
        if ($name === '' || strlen($name) > 120) {
            throw new InvalidArgumentException('Le nom de la catégorie est obligatoire (120 caractères maximum).');
        }
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1 || strlen($slug) > 120) {
            throw new InvalidArgumentException('Le slug doit contenir des lettres minuscules, chiffres et tirets.');
        }
        $this->validateCategoryParent($categoryId, $parentId);

        $existing = $this->db->runQuery(
            'SELECT id FROM categories WHERE slug = ?',
            [$slug]
        )->fetch(PDO::FETCH_ASSOC);
        if (is_array($existing) && (int) $existing['id'] !== $categoryId) {
            throw new InvalidArgumentException('Ce slug de catégorie est déjà utilisé.');
        }

        if ($categoryId === null) {
            $this->db->runQuery(
                'INSERT INTO categories (nom, slug, parent_id, active) VALUES (?, ?, ?, ?)',
                [$name, $slug, $parentId, $active ? 1 : 0]
            );
            return;
        }

        $updated = $this->db->runQuery(
            'UPDATE categories SET nom = ?, slug = ?, parent_id = ?, active = ? WHERE id = ?',
            [$name, $slug, $parentId, $active ? 1 : 0, $categoryId]
        );
        if ($updated->rowCount() === 0 && $this->categoryExists($categoryId) === false) {
            throw new InvalidArgumentException('Catégorie introuvable.');
        }
    }

    public function saveProduct(
        ?int $productId,
        string $reference,
        string $name,
        string $description,
        int $categoryId,
        float $price,
        float $taxRate,
        int $stock,
        int $minimumQuantity,
        bool $active
    ): void {
        $reference = trim($reference);
        $name = trim($name);
        $description = trim($description);
        if ($reference === '' || strlen($reference) > 80) {
            throw new InvalidArgumentException('La référence est obligatoire (80 caractères maximum).');
        }
        if ($name === '' || strlen($name) > 120) {
            throw new InvalidArgumentException('Le nom du produit est obligatoire (120 caractères maximum).');
        }
        if (strlen($description) > 2000) {
            throw new InvalidArgumentException('La description ne peut pas dépasser 2 000 caractères.');
        }
        if ($categoryId < 1 || !$this->categoryExists($categoryId)) {
            throw new InvalidArgumentException('Sélectionnez une catégorie valide.');
        }
        if (!is_finite($price) || $price < 0) {
            throw new InvalidArgumentException('Le prix HT doit être un nombre positif ou nul.');
        }
        if (!is_finite($taxRate) || $taxRate < 0 || $taxRate > 100) {
            throw new InvalidArgumentException('Le taux de TVA doit être compris entre 0 et 100.');
        }
        if ($stock < 0 || $minimumQuantity < 1) {
            throw new InvalidArgumentException('Le stock doit être positif ou nul et le minimum supérieur à zéro.');
        }

        $existing = $this->db->runQuery(
            'SELECT id FROM produits WHERE reference = ?',
            [$reference]
        )->fetch(PDO::FETCH_ASSOC);
        if (is_array($existing) && (int) $existing['id'] !== $productId) {
            throw new InvalidArgumentException('Cette référence produit est déjà utilisée.');
        }

        if ($productId === null) {
            $this->db->runQuery(
                'INSERT INTO produits
                 (reference, nom, description, categorie_id, prix_ht, taux_tva, stock, quantite_mini, actif)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $reference,
                    $name,
                    $description,
                    $categoryId,
                    $price,
                    $taxRate,
                    $stock,
                    $minimumQuantity,
                    $active ? 1 : 0,
                ]
            );
            return;
        }

        $updated = $this->db->runQuery(
            'UPDATE produits SET reference = ?, nom = ?, description = ?, categorie_id = ?,
             prix_ht = ?, taux_tva = ?, stock = ?, quantite_mini = ?, actif = ?, maj_le = CURRENT_TIMESTAMP
             WHERE id = ?',
            [
                $reference,
                $name,
                $description,
                $categoryId,
                $price,
                $taxRate,
                $stock,
                $minimumQuantity,
                $active ? 1 : 0,
                $productId,
            ]
        );
        if ($updated->rowCount() === 0 && !$this->productExists($productId)) {
            throw new InvalidArgumentException('Produit introuvable.');
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function adminUsers(): array
    {
        return $this->db->runQuery(
            'SELECT utilisateurs.id, utilisateurs.nom, utilisateurs.email, utilisateurs.role_id,
                    roles.libelle AS role_libelle, utilisateurs.email_verifie, utilisateurs.actif
             FROM utilisateurs JOIN roles ON roles.id = utilisateurs.role_id
             ORDER BY utilisateurs.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function adminRoles(): array
    {
        return $this->db->runQuery(
            'SELECT id, nom, libelle FROM roles ORDER BY id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createManagedUser(string $name, string $email, string $password, int $roleId): void
    {
        [$name, $email] = $this->validatedUserIdentity($name, $email);
        $this->validateManagedRole($roleId);
        $this->validatePassword($password);
        $this->ensureEmailAvailable($email);

        $this->db->runQuery(
            'INSERT INTO utilisateurs (email, mot_de_passe_hash, nom, role_id)
             VALUES (?, ?, ?, ?)',
            [$email, password_hash($password, PASSWORD_DEFAULT), $name, $roleId]
        );
    }

    public function updateManagedUser(
        int $userId,
        int $adminId,
        string $name,
        string $email,
        int $roleId,
        bool $active,
        string $newPassword
    ): void {
        [$name, $email] = $this->validatedUserIdentity($name, $email);
        $this->validateManagedRole($roleId);
        if ($newPassword !== '') {
            $this->validatePassword($newPassword);
        }
        $this->ensureEmailAvailable($email, $userId);

        $this->db->beginTransaction();
        try {
            $current = $this->db->runQuery(
                'SELECT role_id, actif FROM utilisateurs WHERE id = ?',
                [$userId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!is_array($current)) {
                throw new InvalidArgumentException('Utilisateur introuvable.');
            }

            if ($userId === $adminId && ($roleId !== 1 || !$active)) {
                throw new InvalidArgumentException('Vous ne pouvez pas désactiver ou rétrograder votre propre compte.');
            }

            $removingActiveAdmin = (int) $current['role_id'] === 1
                && (int) $current['actif'] === 1
                && ($roleId !== 1 || !$active);
            if ($removingActiveAdmin) {
                $activeAdmins = (int) $this->db->fetchField(
                    'SELECT COUNT(*) FROM utilisateurs WHERE role_id = 1 AND actif = 1'
                );
                if ($activeAdmins <= 1) {
                    throw new InvalidArgumentException('Il doit rester au moins un compte administrateur actif.');
                }
            }

            if ($newPassword === '') {
                $this->db->runQuery(
                    'UPDATE utilisateurs SET nom = ?, email = ?, role_id = ?, actif = ?,
                     maj_le = CURRENT_TIMESTAMP WHERE id = ?',
                    [$name, $email, $roleId, $active ? 1 : 0, $userId]
                );
            } else {
                $this->db->runQuery(
                    'UPDATE utilisateurs SET nom = ?, email = ?, role_id = ?, actif = ?,
                     mot_de_passe_hash = ?, tentatives_echec = 0, verrouille_jusqu_a = NULL,
                     maj_le = CURRENT_TIMESTAMP WHERE id = ?',
                    [
                        $name,
                        $email,
                        $roleId,
                        $active ? 1 : 0,
                        password_hash($newPassword, PASSWORD_DEFAULT),
                        $userId,
                    ]
                );
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /**
     * @param array<int|string,mixed> $cart Product ID => quantity
     * @return array{items:array<int,array<string,mixed>>,unavailable:array<int,int>,errors:array<int,string>,total_ht:float,total_tva:float,total_ttc:float,can_order:bool}
     */
    public function cartContents(array $cart): array
    {
        $items = [];
        $unavailable = [];
        $errors = [];
        $totalHt = 0.0;
        $totalTva = 0.0;

        foreach ($cart as $productId => $quantity) {
            $product = $this->product((int) $productId);
            if ($product === null) {
                $unavailable[] = (int) $productId;
                continue;
            }

            $lineHt = round((float) $product['prix_ht'] * $quantity, 2);
            $lineTva = round($lineHt * (float) $product['taux_tva'] / 100, 2);
            $product['quantite_panier'] = $quantity;
            $product['total_ligne_ht'] = $lineHt;
            $product['total_ligne_tva'] = $lineTva;
            $product['total_ligne_ttc'] = $lineHt + $lineTva;
            $items[] = $product;
            $totalHt += $lineHt;
            $totalTva += $lineTva;

            if ($quantity < (int) $product['quantite_mini']) {
                $errors[] = 'La quantité minimale pour ' . $product['nom'] . ' est de '
                    . $product['quantite_mini'] . '.';
            }
            if ($quantity > (int) $product['stock']) {
                $errors[] = 'Stock insuffisant pour ' . $product['nom'] . '.';
            }
        }

        return [
            'items' => $items,
            'unavailable' => $unavailable,
            'errors' => $errors,
            'total_ht' => round($totalHt, 2),
            'total_tva' => round($totalTva, 2),
            'total_ttc' => round($totalHt + $totalTva, 2),
            'can_order' => $items !== [] && $unavailable === [] && $errors === [],
        ];
    }

    /**
     * @return array{products:array<int,array<string,mixed>>,total:int,page:int,pages:int}
     */
    public function catalog(
        string $search,
        ?int $categoryId,
        ?float $minPrice,
        ?float $maxPrice,
        bool $inStock,
        int $page
    ): array {
        $where = ['produits.actif = 1'];
        $parameters = [];
        if ($search !== '') {
            $where[] = 'produits.nom LIKE ?';
            $parameters[] = '%' . $search . '%';
        }
        if ($categoryId !== null) {
            $where[] = 'produits.categorie_id = ?';
            $parameters[] = $categoryId;
        }
        if ($minPrice !== null) {
            $where[] = 'produits.prix_ht >= ?';
            $parameters[] = $minPrice;
        }
        if ($maxPrice !== null) {
            $where[] = 'produits.prix_ht <= ?';
            $parameters[] = $maxPrice;
        }
        if ($inStock) {
            $where[] = 'produits.stock > 0';
        }
        $whereSql = implode(' AND ', $where);
        $count = (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM produits WHERE ' . $whereSql,
            $parameters
        )->fetchColumn();
        $perPage = 4;
        $pages = max(1, (int) ceil($count / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $products = $this->db->runQuery(
            'SELECT produits.id, produits.reference, produits.nom, produits.description,
                    produits.prix_ht, produits.taux_tva, produits.stock, produits.quantite_mini,
                    produits.categorie_id, categories.nom AS categorie_nom
             FROM produits LEFT JOIN categories ON categories.id = produits.categorie_id
             WHERE ' . $whereSql . '
             ORDER BY produits.nom, produits.id
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $parameters
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'products' => $products,
            'total' => $count,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function product(int $id): ?array
    {
        $product = $this->db->runQuery(
            'SELECT produits.id, produits.reference, produits.nom, produits.description,
                    produits.prix_ht, produits.taux_tva, produits.stock, produits.quantite_mini,
                    produits.categorie_id, categories.nom AS categorie_nom
             FROM produits LEFT JOIN categories ON categories.id = produits.categorie_id
             WHERE produits.id = ? AND produits.actif = 1',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($product) ? $product : null;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function user(int $id): ?array
    {
        $user = $this->db->runQuery(
            'SELECT id, email, nom, role_id, actif FROM utilisateurs WHERE id = ?',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($user) && (int) $user['actif'] === 1 ? $user : null;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function authenticate(string $email, string $password): ?array
    {
        $statement = $this->db->runQuery(
            'SELECT id, email, nom, role_id, mot_de_passe_hash, actif, tentatives_echec, verrouille_jusqu_a
             FROM utilisateurs WHERE email = ?',
            [trim($email)]
        );
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if (!is_array($user) || (int) $user['actif'] !== 1) {
            return null;
        }

        if ($user['verrouille_jusqu_a'] !== null && strtotime((string) $user['verrouille_jusqu_a']) > time()) {
            return null;
        }

        if (!password_verify($password, (string) $user['mot_de_passe_hash'])) {
            $this->db->runQuery(
                "UPDATE utilisateurs
                 SET tentatives_echec = tentatives_echec + 1,
                     verrouille_jusqu_a = CASE
                         WHEN tentatives_echec + 1 >= 5 THEN datetime('now', '+15 minutes')
                         ELSE verrouille_jusqu_a
                     END
                 WHERE id = ?",
                [(int) $user['id']]
            );
            return null;
        }

        $this->db->runQuery(
            'UPDATE utilisateurs SET tentatives_echec = 0, verrouille_jusqu_a = NULL WHERE id = ?',
            [(int) $user['id']]
        );
        unset($user['mot_de_passe_hash'], $user['tentatives_echec'], $user['verrouille_jusqu_a']);

        return $user;
    }

    public function register(string $name, string $email, string $password): void
    {
        $name = trim($name);
        $email = strtolower(trim($email));

        if ($name === '' || strlen($name) > 120) {
            throw new InvalidArgumentException('Le nom est obligatoire (120 caractères maximum).');
        }
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Adresse e-mail invalide.');
        }
        $this->validatePassword($password);

        $existing = $this->db->runQuery(
            'SELECT id FROM utilisateurs WHERE email = ?',
            [$email]
        )->fetch(PDO::FETCH_ASSOC);
        if (is_array($existing)) {
            throw new InvalidArgumentException('Cette adresse e-mail est déjà utilisée.');
        }

        $this->db->runQuery(
            'INSERT INTO utilisateurs (email, mot_de_passe_hash, nom, role_id)
             VALUES (?, ?, ?, 2)',
            [$email, password_hash($password, PASSWORD_DEFAULT), $name]
        );
    }

    /**
     * Return a one-time token only for delivery to the matching user's email.
     */
    public function createPasswordResetToken(string $email): ?string
    {
        $user = $this->db->runQuery(
            'SELECT id FROM utilisateurs WHERE email = ? AND actif = 1',
            [strtolower(trim($email))]
        )->fetch(PDO::FETCH_ASSOC);

        if (!is_array($user)) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $this->db->runQuery(
            'UPDATE reinitialisations_mot_de_passe
             SET utilise_le = CURRENT_TIMESTAMP
             WHERE utilisateur_id = ? AND utilise_le IS NULL',
            [(int) $user['id']]
        );
        $this->db->runQuery(
            "INSERT INTO reinitialisations_mot_de_passe (utilisateur_id, jeton_hash, expire_le)
             VALUES (?, ?, datetime('now', '+1 hour'))",
            [(int) $user['id'], hash('sha256', $token)]
        );

        return $token;
    }

    public function resetPassword(string $token, string $password): bool
    {
        $this->validatePassword($password);
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $reset = $this->db->runQuery(
                "SELECT id, utilisateur_id
                 FROM reinitialisations_mot_de_passe
                 WHERE jeton_hash = ? AND utilise_le IS NULL AND expire_le > CURRENT_TIMESTAMP",
                [hash('sha256', $token)]
            )->fetch(PDO::FETCH_ASSOC);
            if (!is_array($reset)) {
                $this->db->rollBack();
                return false;
            }

            $consumed = $this->db->runQuery(
                'UPDATE reinitialisations_mot_de_passe SET utilise_le = CURRENT_TIMESTAMP
                 WHERE id = ? AND utilise_le IS NULL AND expire_le > CURRENT_TIMESTAMP',
                [(int) $reset['id']]
            );
            if ($consumed->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->runQuery(
                'UPDATE utilisateurs SET mot_de_passe_hash = ?, tentatives_echec = 0,
                 verrouille_jusqu_a = NULL, maj_le = CURRENT_TIMESTAMP WHERE id = ?',
                [password_hash($password, PASSWORD_DEFAULT), (int) $reset['utilisateur_id']]
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return true;
    }

    /**
     * @param array<int|string,mixed> $quantities Product ID => requested quantity
     * @return string Order reference
     */
    public function placeOrder(int $userId, array $quantities, string $note): string
    {
        if ($quantities === [] || count($quantities) > 50) {
            throw new InvalidArgumentException('Une commande doit contenir de 1 à 50 produits.');
        }
        if (strlen(trim($note)) > 500) {
            throw new InvalidArgumentException('La note ne peut pas dépasser 500 caractères.');
        }

        $lines = [];
        foreach ($quantities as $productId => $rawQuantity) {
            if (!is_scalar($productId) || preg_match('/^[1-9][0-9]*$/', (string) $productId) !== 1) {
                throw new InvalidArgumentException('Produit invalide.');
            }
            if (!is_string($rawQuantity) && !is_int($rawQuantity)) {
                throw new InvalidArgumentException('Quantité invalide.');
            }
            if ((string) $rawQuantity === '' || (string) $rawQuantity === '0') {
                continue;
            }
            if (preg_match('/^[1-9][0-9]*$/', (string) $rawQuantity) !== 1) {
                throw new InvalidArgumentException('Quantité invalide.');
            }
            $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity < 1) {
                throw new InvalidArgumentException('Quantité invalide.');
            }
            $lines[(int) $productId] = (int) $quantity;
        }
        if ($lines === []) {
            throw new InvalidArgumentException('Indiquez une quantité valide pour au moins un produit.');
        }

        $this->db->beginTransaction();
        try {
            $validatedLines = [];
            $totalHt = 0.0;
            $totalTva = 0.0;
            foreach ($lines as $productId => $quantity) {
                $product = $this->db->runQuery(
                    'SELECT id, nom, prix_ht, taux_tva, stock, quantite_mini
                     FROM produits WHERE id = ? AND actif = 1',
                    [$productId]
                )->fetch(PDO::FETCH_ASSOC);

                if (!is_array($product)) {
                    throw new InvalidArgumentException('Un produit sélectionné n’est plus disponible.');
                }
                if ($quantity < (int) $product['quantite_mini']) {
                    throw new InvalidArgumentException(
                        'La quantité minimale pour ' . $product['nom'] . ' est de '
                        . $product['quantite_mini'] . '.'
                    );
                }
                if ($quantity > (int) $product['stock']) {
                    throw new InvalidArgumentException('Stock insuffisant pour ' . $product['nom'] . '.');
                }

                $lineHt = round((float) $product['prix_ht'] * $quantity, 2);
                $lineTva = round($lineHt * (float) $product['taux_tva'] / 100, 2);
                $validatedLines[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_price' => (float) $product['prix_ht'],
                    'tax_rate' => (float) $product['taux_tva'],
                    'line_total' => $lineHt,
                ];
                $totalHt += $lineHt;
                $totalTva += $lineTva;
            }

            $reference = 'CMD-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $pendingStatusId = $this->orderStatusId('en_attente');
            $this->db->runQuery(
                "INSERT INTO commandes
                 (reference, utilisateur_id, statut_id, total_ht, total_tva, total_ttc, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [
                    $reference,
                    $userId,
                    $pendingStatusId,
                    round($totalHt, 2),
                    round($totalTva, 2),
                    round($totalHt + $totalTva, 2),
                    trim($note),
                ]
            );
            $orderId = (int) $this->db->lastInsertId();

            foreach ($validatedLines as $line) {
                $updated = $this->db->runQuery(
                    'UPDATE produits SET stock = stock - ? WHERE id = ? AND stock >= ?',
                    [$line['quantity'], $line['product_id'], $line['quantity']]
                );
                if ($updated->rowCount() !== 1) {
                    throw new InvalidArgumentException('Le stock a changé. Vérifiez votre commande et réessayez.');
                }
                $this->db->runQuery(
                    'INSERT INTO lignes_commande
                     (commande_id, produit_id, quantite, prix_unitaire, taux_tva, total_ligne)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $orderId,
                        $line['product_id'],
                        $line['quantity'],
                        $line['unit_price'],
                        $line['tax_rate'],
                        $line['line_total'],
                    ]
                );
                $this->db->runQuery(
                    "INSERT INTO mouvements_stock (produit_id, delta, raison, utilisateur_id)
                     VALUES (?, ?, 'commande', ?)",
                    [$line['product_id'], -$line['quantity'], $userId]
                );
            }

            $this->db->commit();
            return $reference;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function orders(?int $userId = null): array
    {
        $sql = 'SELECT commandes.*, statuts_commande.code AS statut_code,
                       statuts_commande.libelle AS statut_libelle,
                       utilisateurs.nom AS client_nom, utilisateurs.email AS client_email
                FROM commandes
                JOIN statuts_commande ON statuts_commande.id = commandes.statut_id
                JOIN utilisateurs ON utilisateurs.id = commandes.utilisateur_id';
        $parameters = [];
        if ($userId !== null) {
            $sql .= ' WHERE commandes.utilisateur_id = ?';
            $parameters[] = $userId;
        }
        $sql .= ' ORDER BY commandes.cree_le DESC, commandes.id DESC';

        $orders = $this->db->runQuery($sql, $parameters)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($orders as &$order) {
            $order['can_cancel'] = $userId !== null
                && in_array($order['statut_code'], self::CLIENT_CANCELLABLE_ORDER_STATUSES, true);
            $order['lignes'] = $this->db->runQuery(
                'SELECT lignes_commande.*, produits.nom AS produit_nom, produits.reference
                 FROM lignes_commande JOIN produits ON produits.id = lignes_commande.produit_id
                 WHERE lignes_commande.commande_id = ? ORDER BY lignes_commande.id',
                [(int) $order['id']]
            )->fetchAll(PDO::FETCH_ASSOC);
        }
        unset($order);

        return $orders;
    }

    /**
     * @return array{orders:array<int,array<string,mixed>>,total:int,page:int,pages:int}
     */
    public function orderPage(
        ?int $userId,
        string $search,
        ?int $statusId,
        int $page,
        bool $manageStatuses
    ): array {
        $where = [];
        $parameters = [];
        if ($userId !== null) {
            $where[] = 'commandes.utilisateur_id = ?';
            $parameters[] = $userId;
        }
        if ($search !== '') {
            if ($userId === null) {
                $where[] = '(commandes.reference LIKE ? OR utilisateurs.nom LIKE ? OR utilisateurs.email LIKE ?)';
                $parameters[] = '%' . $search . '%';
                $parameters[] = '%' . $search . '%';
                $parameters[] = '%' . $search . '%';
            } else {
                $where[] = 'commandes.reference LIKE ?';
                $parameters[] = '%' . $search . '%';
            }
        }
        if ($statusId !== null) {
            $where[] = 'commandes.statut_id = ?';
            $parameters[] = $statusId;
        }
        $whereSql = $where === [] ? '1 = 1' : implode(' AND ', $where);
        $joins = ' FROM commandes
                   JOIN statuts_commande ON statuts_commande.id = commandes.statut_id
                   JOIN utilisateurs ON utilisateurs.id = commandes.utilisateur_id';
        $total = (int) $this->db->runQuery(
            'SELECT COUNT(*)' . $joins . ' WHERE ' . $whereSql,
            $parameters
        )->fetchColumn();
        $perPage = 8;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $orders = $this->db->runQuery(
            'SELECT commandes.*, statuts_commande.code AS statut_code,
                    statuts_commande.libelle AS statut_libelle,
                    utilisateurs.nom AS client_nom, utilisateurs.email AS client_email'
            . $joins . '
             WHERE ' . $whereSql . '
             ORDER BY commandes.cree_le DESC, commandes.id DESC
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $parameters
        )->fetchAll(PDO::FETCH_ASSOC);

        if ($orders !== []) {
            $ids = array_map('intval', array_column($orders, 'id'));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $lines = $this->db->runQuery(
                'SELECT lignes_commande.*, produits.nom AS produit_nom, produits.reference
                 FROM lignes_commande JOIN produits ON produits.id = lignes_commande.produit_id
                 WHERE lignes_commande.commande_id IN (' . $placeholders . ')
                 ORDER BY lignes_commande.commande_id, lignes_commande.id',
                $ids
            )->fetchAll(PDO::FETCH_ASSOC);
            $linesByOrder = [];
            foreach ($lines as $line) {
                $linesByOrder[(int) $line['commande_id']][] = $line;
            }

            foreach ($orders as &$order) {
                $orderId = (int) $order['id'];
                $order['lignes'] = $linesByOrder[$orderId] ?? [];
                $order['can_cancel'] = $userId !== null
                    && in_array($order['statut_code'], self::CLIENT_CANCELLABLE_ORDER_STATUSES, true);
                if ($manageStatuses) {
                    $order['admin_statuses'] = $this->adminOrderStatuses((string) $order['statut_code']);
                }
            }
            unset($order);
        }

        return ['orders' => $orders, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /**
     * @return array<int,array{id:int,code:string,libelle:string}>
     */
    public function adminOrderStatuses(string $currentCode): array
    {
        $allowedCodes = array_merge(
            [$currentCode],
            self::ADMIN_ORDER_TRANSITIONS[$currentCode] ?? []
        );

        return array_values(array_filter(
            $this->orderStatuses(),
            static function (array $status) use ($allowedCodes): bool {
                return in_array($status['code'], $allowedCodes, true);
            }
        ));
    }

    /**
     * @return array<int,array{id:int,code:string,libelle:string}>
     */
    public function orderStatusOptions(): array
    {
        return $this->orderStatuses();
    }

    /** @return array<int,array<string,mixed>> */
    public function adminOrders(): array
    {
        $orders = $this->orders();
        foreach ($orders as &$order) {
            $order['admin_statuses'] = $this->adminOrderStatuses((string) $order['statut_code']);
        }
        unset($order);

        return $orders;
    }

    public function updateOrderStatus(int $orderId, int $statusId): void
    {
        $target = $this->db->runQuery(
            'SELECT id, code FROM statuts_commande WHERE id = ?',
            [$statusId]
        )->fetch(PDO::FETCH_ASSOC);
        if (!is_array($target)) {
            throw new InvalidArgumentException('Statut de commande invalide.');
        }

        $this->db->beginTransaction();
        try {
            $order = $this->db->runQuery(
                'SELECT commandes.id, commandes.statut_id, statuts_commande.code AS statut_code
                 FROM commandes
                 JOIN statuts_commande ON statuts_commande.id = commandes.statut_id
                 WHERE commandes.id = ?',
                [$orderId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!is_array($order)) {
                throw new InvalidArgumentException('Commande introuvable.');
            }
            if ((int) $order['statut_id'] === $statusId) {
                $this->db->commit();
                return;
            }

            $currentCode = (string) $order['statut_code'];
            if (!in_array($target['code'], self::ADMIN_ORDER_TRANSITIONS[$currentCode] ?? [], true)) {
                throw new InvalidArgumentException('Cette transition de statut n’est pas autorisée.');
            }

            $updated = $this->db->runQuery(
                'UPDATE commandes SET statut_id = ?, maj_le = CURRENT_TIMESTAMP
                 WHERE id = ? AND statut_id = ?',
                [$statusId, $orderId, (int) $order['statut_id']]
            );
            if ($updated->rowCount() !== 1) {
                throw new InvalidArgumentException('Cette commande a été modifiée. Rechargez la page.');
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function cancelOrder(int $orderId, int $clientId): void
    {
        $cancelledStatusId = $this->orderStatusId('annulee');
        $this->db->beginTransaction();
        try {
            $order = $this->db->runQuery(
                'SELECT commandes.id, commandes.statut_id, statuts_commande.code AS statut_code
                 FROM commandes
                 JOIN statuts_commande ON statuts_commande.id = commandes.statut_id
                 WHERE commandes.id = ? AND commandes.utilisateur_id = ?',
                [$orderId, $clientId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!is_array($order)) {
                throw new InvalidArgumentException('Commande introuvable.');
            }
            if ($order['statut_code'] === 'annulee') {
                $this->db->commit();
                return;
            }
            if (!in_array($order['statut_code'], self::CLIENT_CANCELLABLE_ORDER_STATUSES, true)) {
                throw new InvalidArgumentException('Une commande confirmée ne peut plus être annulée.');
            }

            $updated = $this->db->runQuery(
                'UPDATE commandes SET statut_id = ?, maj_le = CURRENT_TIMESTAMP
                 WHERE id = ? AND utilisateur_id = ? AND statut_id = ?',
                [$cancelledStatusId, $orderId, $clientId, (int) $order['statut_id']]
            );
            if ($updated->rowCount() !== 1) {
                throw new InvalidArgumentException('Cette commande a été modifiée. Rechargez la page.');
            }

            $lines = $this->db->runQuery(
                'SELECT produit_id, quantite FROM lignes_commande WHERE commande_id = ?',
                [$orderId]
            )->fetchAll(PDO::FETCH_ASSOC);
            foreach ($lines as $line) {
                $productId = (int) $line['produit_id'];
                $quantity = (int) $line['quantite'];
                $this->db->runQuery(
                    'UPDATE produits SET stock = stock + ? WHERE id = ?',
                    [$quantity, $productId]
                );
                $this->db->runQuery(
                    "INSERT INTO mouvements_stock (produit_id, delta, raison, utilisateur_id)
                     VALUES (?, ?, 'annulation_commande', ?)",
                    [$productId, $quantity, $clientId]
                );
            }

            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /**
     * @return array<int,array{id:int,code:string,libelle:string}>
     */
    private function orderStatuses(): array
    {
        return $this->db->runQuery(
            'SELECT id, code, libelle FROM statuts_commande ORDER BY id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function orderStatusId(string $code): int
    {
        $statusId = $this->db->fetchField(
            'SELECT id FROM statuts_commande WHERE code = ?',
            [$code]
        );
        if ($statusId === false || $statusId === null) {
            throw new InvalidArgumentException('Le statut de commande requis est introuvable.');
        }

        return (int) $statusId;
    }

    private function categoryExists(int $categoryId): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM categories WHERE id = ?',
            [$categoryId]
        ) > 0;
    }

    private function validateCategoryParent(?int $categoryId, ?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }
        if ($parentId < 1 || !$this->categoryExists($parentId)) {
            throw new InvalidArgumentException('La catégorie parente sélectionnée est invalide.');
        }

        $visited = [];
        $currentId = $parentId;
        while ($currentId !== null) {
            if ($currentId === $categoryId || isset($visited[$currentId])) {
                throw new InvalidArgumentException('Cette catégorie créerait une hiérarchie circulaire.');
            }
            $visited[$currentId] = true;
            $parent = $this->db->runQuery(
                'SELECT parent_id FROM categories WHERE id = ?',
                [$currentId]
            )->fetchColumn();
            if ($parent === false) {
                throw new InvalidArgumentException('La catégorie parente sélectionnée est invalide.');
            }
            $currentId = $parent === null ? null : (int) $parent;
        }
    }

    private function productExists(int $productId): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM produits WHERE id = ?',
            [$productId]
        ) > 0;
    }

    /**
     * @return array{string,string}
     */
    private function validatedUserIdentity(string $name, string $email): array
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        if ($name === '' || strlen($name) > 120) {
            throw new InvalidArgumentException('Le nom est obligatoire (120 caractères maximum).');
        }
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Adresse e-mail invalide.');
        }

        return [$name, $email];
    }

    private function validateManagedRole(int $roleId): void
    {
        if (!in_array($roleId, [1, 2, 3], true)) {
            throw new InvalidArgumentException('Sélectionnez un rôle valide.');
        }
    }

    private function ensureEmailAvailable(string $email, ?int $exceptUserId = null): void
    {
        $sql = 'SELECT id FROM utilisateurs WHERE email = ?';
        $parameters = [$email];
        if ($exceptUserId !== null) {
            $sql .= ' AND id <> ?';
            $parameters[] = $exceptUserId;
        }

        if (is_array($this->db->runQuery($sql, $parameters)->fetch(PDO::FETCH_ASSOC))) {
            throw new InvalidArgumentException('Cette adresse e-mail est déjà utilisée.');
        }
    }

    private function validatePassword(string $password): void
    {
        if (strlen($password) < 8 || strlen($password) > 72) {
            throw new InvalidArgumentException('Le mot de passe doit contenir de 8 à 72 caractères.');
        }
    }
}
