<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\GrossisteService;
use flight\database\SimplePdo;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class GrossisteServiceTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var GrossisteService */
    private $service;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $schemaPath = dirname(__DIR__, 2) . '/migrations/schema.sql';
        $schema = file_get_contents($schemaPath);
        if ($schema === false) {
            $this->fail('Unable to read the SQLite schema.');
        }

        $lines = preg_split('/\R/u', $schema);
        $withoutComments = [];
        if ($lines !== false) {
            foreach ($lines as $line) {
                if (strpos(ltrim($line), '--') !== 0) {
                    $withoutComments[] = $line;
                }
            }
        }
        $statements = preg_split('/;\s*(?:\R|$)/u', implode("\n", $withoutComments));
        if ($statements === false) {
            $this->fail('Unable to parse the SQLite schema.');
        }
        foreach ($statements as $statement) {
            if (trim($statement) !== '') {
                $this->db->exec($statement);
            }
        }

        $this->db->runQuery(
            "INSERT INTO categories (id, nom, slug) VALUES
             (1, 'Bureau', 'bureau-test'),
             (2, 'Électronique', 'electronique-test')"
        );
        $this->db->runQuery(
            "INSERT INTO produits
             (id, reference, nom, categorie_id, prix_ht, taux_tva, stock, quantite_mini)
             VALUES (1, 'P-1', 'Produit un', 1, 10, 20, 20, 2),
                    (2, 'P-2', 'Produit deux', 2, 5, 10, 1, 1),
                    (3, 'P-3', 'Papier A4', 1, 12, 20, 0, 1),
                    (4, 'P-4', 'Café moulu', 1, 14, 5.5, 4, 1),
                    (5, 'P-5', 'Clavier compact', 2, 30, 20, 5, 1),
                    (6, 'P-6', 'Souris optique', 2, 15, 20, 10, 1)"
        );
        $this->service = new GrossisteService($this->db);
    }

    public function testCatalogFiltersAndPaginatesFourProducts(): void
    {
        $firstPage = $this->service->catalog('', null, null, null, false, 1);
        $secondPage = $this->service->catalog('', null, null, null, false, 2);
        $filtered = $this->service->catalog('', 1, 10, 13, true, 1);
        $searched = $this->service->catalog('Café', null, null, null, false, 1);

        $this->assertSame(6, $firstPage['total']);
        $this->assertSame(2, $firstPage['pages']);
        $this->assertCount(4, $firstPage['products']);
        $this->assertCount(2, $secondPage['products']);
        $this->assertCount(1, $filtered['products']);
        $this->assertSame(1, (int) $filtered['products'][0]['id']);
        $this->assertCount(1, $searched['products']);
        $this->assertSame('Café moulu', $searched['products'][0]['nom']);
    }

    public function testCartContentsCalculatesTotalsAndBlocksInvalidQuantities(): void
    {
        $validCart = $this->service->cartContents([1 => 2]);
        $invalidCart = $this->service->cartContents([1 => 1]);

        $this->assertTrue($validCart['can_order']);
        $this->assertSame(24.0, $validCart['total_ttc']);
        $this->assertFalse($invalidCart['can_order']);
        $this->assertNotEmpty($invalidCart['errors']);
    }

    public function testRegistrationAlwaysCreatesAClientAndPasswordResetIsSingleUse(): void
    {
        $this->service->register('Alice Client', 'Alice@Example.test', 'clientPass123');
        $user = $this->service->authenticate('alice@example.test', 'clientPass123');

        $this->assertNotNull($user);
        $this->assertSame(2, (int) $user['role_id']);

        $token = $this->service->createPasswordResetToken('alice@example.test');
        $this->assertIsString($token);
        $this->assertTrue($this->service->resetPassword($token, 'newClientPass123'));
        $this->assertFalse($this->service->resetPassword($token, 'anotherPass123'));
        $this->assertNotNull($this->service->authenticate('alice@example.test', 'newClientPass123'));
    }

    public function testAdminCanCreateAndEditCategoriesAndProducts(): void
    {
        $this->service->saveCategory(null, 'Fournitures', 'fournitures', null, true);
        $categoryId = (int) $this->db->fetchField(
            "SELECT id FROM categories WHERE slug = 'fournitures'"
        );
        $this->service->saveProduct(
            null,
            'NEW-001',
            'Carton de cahiers',
            'Cahiers lignés par lot.',
            $categoryId,
            12.5,
            20,
            30,
            2,
            true
        );
        $productId = (int) $this->db->fetchField(
            "SELECT id FROM produits WHERE reference = 'NEW-001'"
        );

        $this->service->saveCategory($categoryId, 'Papeterie', 'papeterie', 1, false);
        $this->service->saveProduct(
            $productId,
            'NEW-002',
            'Cahiers premium',
            'Nouveau descriptif.',
            $categoryId,
            14,
            5.5,
            20,
            3,
            false
        );

        $category = $this->db->runQuery(
            'SELECT nom, slug, parent_id, active FROM categories WHERE id = ?',
            [$categoryId]
        )->fetch(\PDO::FETCH_ASSOC);
        $product = $this->db->runQuery(
            'SELECT reference, nom, categorie_id, prix_ht, stock, quantite_mini, actif
             FROM produits WHERE id = ?',
            [$productId]
        )->fetch(\PDO::FETCH_ASSOC);

        $this->assertSame('Papeterie', $category['nom']);
        $this->assertSame('papeterie', $category['slug']);
        $this->assertSame(1, (int) $category['parent_id']);
        $this->assertSame(0, (int) $category['active']);
        $this->assertSame('NEW-002', $product['reference']);
        $this->assertSame('Cahiers premium', $product['nom']);
        $this->assertSame($categoryId, (int) $product['categorie_id']);
        $this->assertSame(14.0, (float) $product['prix_ht']);
        $this->assertSame(20, (int) $product['stock']);
        $this->assertSame(3, (int) $product['quantite_mini']);
        $this->assertSame(0, (int) $product['actif']);
    }

    public function testCategoryUpdatesCannotCreateParentCycles(): void
    {
        $this->service->saveCategory(null, 'Parent', 'parent', null, true);
        $parentId = (int) $this->db->fetchField("SELECT id FROM categories WHERE slug = 'parent'");
        $this->service->saveCategory(null, 'Child', 'child', $parentId, true);
        $childId = (int) $this->db->fetchField("SELECT id FROM categories WHERE slug = 'child'");

        try {
            $this->service->saveCategory($parentId, 'Parent', 'parent', $childId, true);
            $this->fail('A category cannot be made a descendant of itself.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('circulaire', $exception->getMessage());
        }
    }

    public function testAdminManagedUsersCanCreateAndEditRolesWithoutReplacingBlankPassword(): void
    {
        $this->service->register('Root Admin', 'root@example.test', 'rootPass123');
        $root = $this->service->authenticate('root@example.test', 'rootPass123');
        $this->assertNotNull($root);
        $this->db->runQuery('UPDATE utilisateurs SET role_id = 1 WHERE id = ?', [(int) $root['id']]);

        $this->service->createManagedUser('New Admin', 'new-admin@example.test', 'adminPass123', 1);
        $newAdmin = $this->service->authenticate('new-admin@example.test', 'adminPass123');
        $this->assertNotNull($newAdmin);
        $this->assertSame(1, (int) $newAdmin['role_id']);

        $this->service->updateManagedUser(
            (int) $newAdmin['id'],
            (int) $root['id'],
            'Client Changed',
            'changed@example.test',
            2,
            true,
            ''
        );
        $changed = $this->service->authenticate('changed@example.test', 'adminPass123');
        $this->assertNotNull($changed);
        $this->assertSame(2, (int) $changed['role_id']);
    }

    public function testAdminCanCreateManagerAccounts(): void
    {
        $this->service->createManagedUser(
            'Gestionnaire',
            'manager@example.test',
            'managerPass123',
            3
        );
        $manager = $this->service->authenticate('manager@example.test', 'managerPass123');

        $this->assertNotNull($manager);
        $this->assertSame(3, (int) $manager['role_id']);
    }

    public function testAdminListPagesFilterAndPaginate(): void
    {
        for ($number = 7; $number <= 9; $number++) {
            $this->service->saveProduct(
                null,
                'PAGE-' . $number,
                'Produit page ' . $number,
                '',
                1,
                2.0,
                20.0,
                5,
                1,
                true
            );
        }
        for ($number = 1; $number <= 7; $number++) {
            $this->service->saveCategory(null, 'Catégorie page ' . $number, 'categorie-page-' . $number, null, true);
        }
        $passwordHash = password_hash('clientPass123', PASSWORD_DEFAULT);
        for ($number = 1; $number <= 9; $number++) {
            $this->db->runQuery(
                'INSERT INTO utilisateurs (email, mot_de_passe_hash, nom, role_id)
                 VALUES (?, ?, ?, 2)',
                ['page-' . $number . '@example.test', $passwordHash, 'Client page ' . $number]
            );
        }

        $firstProducts = $this->service->adminProductPage('', null, null, null, null, false, 1);
        $secondProducts = $this->service->adminProductPage('', null, null, null, null, false, 2);
        $filteredProducts = $this->service->adminProductPage('PAGE-9', null, true, null, null, false, 1);
        $categoryPage = $this->service->adminCategoryPage('', true, 2);
        $userPage = $this->service->adminUserPage('page-9@', 2, true, 2);

        $this->assertSame(9, $firstProducts['total']);
        $this->assertSame(2, $firstProducts['pages']);
        $this->assertCount(8, $firstProducts['products']);
        $this->assertCount(1, $secondProducts['products']);
        $this->assertSame(1, $filteredProducts['total']);
        $this->assertSame(1, (int) $filteredProducts['products'][0]['actif']);
        $this->assertSame(9, $categoryPage['total']);
        $this->assertCount(1, $categoryPage['categories']);
        $this->assertSame(1, $userPage['total']);
        $this->assertSame('page-9@example.test', $userPage['users'][0]['email']);
    }

    public function testOrderListFiltersStatusOwnerAndIncludesStatusTransitions(): void
    {
        $this->service->register('Alice Client', 'alice@example.test', 'clientPass123');
        $client = $this->service->authenticate('alice@example.test', 'clientPass123');
        $this->assertNotNull($client);
        $reference = $this->service->placeOrder((int) $client['id'], [1 => '2'], '');
        $orderId = (int) $this->db->fetchField('SELECT id FROM commandes');
        $confirmedStatusId = (int) $this->db->fetchField(
            "SELECT id FROM statuts_commande WHERE code = 'confirmee'"
        );
        $this->service->updateOrderStatus($orderId, $confirmedStatusId);

        $page = $this->service->orderPage(null, $reference, $confirmedStatusId, 1, true);
        $clientPage = $this->service->orderPage((int) $client['id'], '', null, 1, false);

        $this->assertSame(1, $page['total']);
        $this->assertSame($reference, $page['orders'][0]['reference']);
        $this->assertCount(1, $page['orders'][0]['lignes']);
        $this->assertSame(1, count($page['orders'][0]['admin_statuses']));
        $this->assertSame('confirmee', $clientPage['orders'][0]['statut_code']);
        $this->assertFalse($clientPage['orders'][0]['can_cancel']);

        for ($number = 1; $number <= 8; $number++) {
            $this->db->runQuery(
                'INSERT INTO commandes (reference, utilisateur_id, statut_id, total_ttc)
                 VALUES (?, ?, 1, 10)',
                ['CMD-PAGE-' . $number, (int) $client['id']]
            );
        }
        $firstPage = $this->service->orderPage(null, '', null, 1, true);
        $secondPage = $this->service->orderPage(null, '', null, 2, true);

        $this->assertSame(9, $firstPage['total']);
        $this->assertSame(2, $firstPage['pages']);
        $this->assertCount(8, $firstPage['orders']);
        $this->assertCount(1, $secondPage['orders']);
    }

    public function testLastActiveAdminCannotBeDemotedOrDisabled(): void
    {
        $this->service->register('Root Admin', 'root@example.test', 'rootPass123');
        $root = $this->service->authenticate('root@example.test', 'rootPass123');
        $this->assertNotNull($root);
        $this->db->runQuery('UPDATE utilisateurs SET role_id = 1 WHERE id = ?', [(int) $root['id']]);

        try {
            $this->service->updateManagedUser(
                (int) $root['id'],
                (int) $root['id'],
                'Root Admin',
                'root@example.test',
                2,
                false,
                ''
            );
            $this->fail('The last active admin must not be demoted or disabled.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('propre compte', $exception->getMessage());
        }

        $this->assertSame(1, (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM utilisateurs WHERE role_id = 1 AND actif = 1'
        ));
    }

    public function testOrderCreatesOneLinePerProductAndUpdatesStockTransactionally(): void
    {
        $this->service->register('Alice Client', 'alice@example.test', 'clientPass123');
        $user = $this->service->authenticate('alice@example.test', 'clientPass123');
        $this->assertNotNull($user);

        $reference = $this->service->placeOrder((int) $user['id'], [1 => '3', 2 => '1'], 'Livrer rapidement');
        $orders = $this->service->orders((int) $user['id']);

        $this->assertStringStartsWith('CMD-' . date('Y') . '-', $reference);
        $this->assertCount(1, $orders);
        $this->assertCount(2, $orders[0]['lignes']);
        $this->assertSame(35.0, (float) $orders[0]['total_ht']);
        $this->assertSame(6.5, (float) $orders[0]['total_tva']);
        $this->assertSame(41.5, (float) $orders[0]['total_ttc']);
        $this->assertSame(17, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id = 1'));
        $this->assertSame(0, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id = 2'));
    }

    public function testInvalidOrderDoesNotPartiallyDeductStock(): void
    {
        $this->service->register('Alice Client', 'alice@example.test', 'clientPass123');
        $user = $this->service->authenticate('alice@example.test', 'clientPass123');
        $this->assertNotNull($user);
        $this->db->exec(
            "CREATE TRIGGER prevent_second_stock_update BEFORE UPDATE OF stock ON produits
             WHEN NEW.id = 2 BEGIN SELECT RAISE(IGNORE); END"
        );

        try {
            $this->service->placeOrder((int) $user['id'], [1 => '2', 2 => '1'], '');
            $this->fail('Expected the stock update to fail.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('stock a changé', $exception->getMessage());
        }

        $this->assertSame(20, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id = 1'));
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM commandes'));
    }

    public function testClientCanCancelAnUnconfirmedOrderAndStockIsReturned(): void
    {
        $this->service->register('Alice Client', 'alice@example.test', 'clientPass123');
        $user = $this->service->authenticate('alice@example.test', 'clientPass123');
        $this->assertNotNull($user);
        $this->service->placeOrder((int) $user['id'], [1 => '2'], '');
        $orderId = (int) $this->db->fetchField('SELECT id FROM commandes');

        $shippedStatusId = (int) $this->db->fetchField(
            "SELECT id FROM statuts_commande WHERE code = 'expediee'"
        );
        $this->service->updateOrderStatus($orderId, $shippedStatusId);
        $this->service->cancelOrder($orderId, (int) $user['id']);

        $this->assertSame(20, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id = 1'));
        $orders = $this->service->orders((int) $user['id']);
        $this->assertSame('annulee', $orders[0]['statut_code']);
        $this->assertFalse($orders[0]['can_cancel']);
        $this->assertSame(
            2,
            (int) $this->db->fetchField(
                "SELECT delta FROM mouvements_stock WHERE raison = 'annulation_commande'"
            )
        );
    }

    public function testClientCannotCancelAConfirmedOrder(): void
    {
        $this->service->register('Alice Client', 'alice@example.test', 'clientPass123');
        $user = $this->service->authenticate('alice@example.test', 'clientPass123');
        $this->assertNotNull($user);
        $this->service->placeOrder((int) $user['id'], [1 => '2'], '');
        $orderId = (int) $this->db->fetchField('SELECT id FROM commandes');
        $confirmedStatusId = (int) $this->db->fetchField(
            "SELECT id FROM statuts_commande WHERE code = 'confirmee'"
        );
        $this->service->updateOrderStatus($orderId, $confirmedStatusId);

        try {
            $this->service->cancelOrder($orderId, (int) $user['id']);
            $this->fail('A confirmed order must not be cancellable.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('confirmée', $exception->getMessage());
        }

        $this->assertSame(18, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id = 1'));
    }

    public function testClientCannotCancelAnotherClientsOrder(): void
    {
        $this->service->register('Alice Client', 'alice@example.test', 'clientPass123');
        $this->service->register('Bob Client', 'bob@example.test', 'clientPass123');
        $alice = $this->service->authenticate('alice@example.test', 'clientPass123');
        $bob = $this->service->authenticate('bob@example.test', 'clientPass123');
        $this->assertNotNull($alice);
        $this->assertNotNull($bob);
        $this->service->placeOrder((int) $bob['id'], [1 => '2'], '');
        $orderId = (int) $this->db->fetchField('SELECT id FROM commandes');

        try {
            $this->service->cancelOrder($orderId, (int) $alice['id']);
            $this->fail('A client must not cancel another client’s order.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('introuvable', $exception->getMessage());
        }

        $this->assertSame(18, (int) $this->db->fetchField('SELECT stock FROM produits WHERE id = 1'));
    }

    public function testAdminTransitionsAllowShippingAndConfirmationButNoReversal(): void
    {
        $this->service->register('Alice Client', 'alice@example.test', 'clientPass123');
        $user = $this->service->authenticate('alice@example.test', 'clientPass123');
        $this->assertNotNull($user);
        $this->service->placeOrder((int) $user['id'], [1 => '2'], '');
        $orderId = (int) $this->db->fetchField('SELECT id FROM commandes');
        $shippedStatusId = (int) $this->db->fetchField(
            "SELECT id FROM statuts_commande WHERE code = 'expediee'"
        );
        $confirmedStatusId = (int) $this->db->fetchField(
            "SELECT id FROM statuts_commande WHERE code = 'confirmee'"
        );
        $pendingStatusId = (int) $this->db->fetchField(
            "SELECT id FROM statuts_commande WHERE code = 'en_attente'"
        );

        $this->service->updateOrderStatus($orderId, $shippedStatusId);
        $this->service->updateOrderStatus($orderId, $confirmedStatusId);
        $this->assertSame(1, count($this->service->adminOrderStatuses('confirmee')));

        try {
            $this->service->updateOrderStatus($orderId, $pendingStatusId);
            $this->fail('A confirmed order must not return to a previous status.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('transition', $exception->getMessage());
        }
    }
}
