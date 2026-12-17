
-- ============================================================
-- seed.sql
-- Données de test pour le site grossiste
-- FlightPHP + SQLite
-- À exécuter après schema.sql
-- ============================================================


BEGIN TRANSACTION;

-- ============================================================
-- 1. UTILISATEURS
-- ============================================================

INSERT INTO utilisateurs (
    id, email, mot_de_passe_hash, nom, role_id,
    email_verifie, actif, tentatives_echec
) VALUES
(1, 'admin@grossiste.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'Administrateur', 1, 1, 1, 0),
(2, 'jean@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'Jean Dupont', 2, 1, 1, 0),
(3, 'marie@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'Marie Martin', 2, 1, 1, 0),
(4, 'pierre@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'Pierre Bernard', 2, 0, 1, 0);

-- ============================================================
-- 2. CATEGORIES
-- ============================================================

INSERT INTO categories (id, nom, slug, parent_id, active) VALUES
(1, 'Informatique', 'informatique', NULL, 1),
(2, 'Ordinateurs', 'ordinateurs', 1, 1),
(3, 'Périphériques', 'peripheriques', 1, 1),
(4, 'Électronique', 'electronique', NULL, 1),
(5, 'Maison et bureau', 'maison-bureau', NULL, 1),
(6, 'Accessoires', 'accessoires', NULL, 1);

-- ============================================================
-- 3. PRODUITS
-- ============================================================

INSERT INTO produits (
    id, reference, nom, description, categorie_id,
    prix_ht, taux_tva, stock, quantite_mini, actif
) VALUES
(1, 'PC-001', 'Ordinateur portable HP',
 'HP 15 pouces, Intel Core i5, 8 Go RAM, SSD 512 Go.', 2,
 450.00, 20, 50, 2, 1),

(2, 'PC-002', 'Ordinateur portable Dell',
 'Dell Latitude, Intel Core i7, 16 Go RAM, SSD 512 Go.', 2,
 650.00, 20, 25, 2, 1),

(3, 'PER-001', 'Clavier mécanique',
 'Clavier USB mécanique avec rétroéclairage.', 3,
 35.00, 20, 120, 5, 1),

(4, 'PER-002', 'Souris sans fil Logitech',
 'Souris optique sans fil USB.', 3,
 18.00, 20, 200, 10, 1),

(5, 'EL-001', 'Écran Samsung 24 pouces',
 'Écran Full HD 24 pouces.', 4,
 125.00, 20, 35, 2, 1),

(6, 'EL-002', 'Imprimante HP',
 'Imprimante multifonction jet d’encre.', 4,
 150.00, 20, 15, 2, 1),

(7, 'MB-001', 'Chaise de bureau',
 'Chaise ergonomique réglable.', 5,
 85.00, 20, 25, 2, 1),

(8, 'MB-002', 'Bureau professionnel',
 'Bureau professionnel en bois.', 5,
 180.00, 20, 10, 1, 1),

(9, 'ACC-001', 'Clé USB 64 Go',
 'Clé USB 3.0 de 64 Go.', 6,
 8.00, 20, 300, 20, 1),

(10, 'ACC-002', 'Disque dur externe 1 To',
 'Disque dur externe USB 3.0.', 6,
 55.00, 20, 0, 2, 1);

-- ============================================================
-- 4. IMAGES DES PRODUITS
-- ============================================================

INSERT INTO images_produits (
    produit_id, url, alt, position
) VALUES
(1, 'https://placehold.co/600x400?text=HP+Laptop', 'Ordinateur HP', 0),
(2, 'https://placehold.co/600x400?text=Dell+Laptop', 'Ordinateur Dell', 0),
(3, 'https://placehold.co/600x400?text=Keyboard', 'Clavier mécanique', 0),
(4, 'https://placehold.co/600x400?text=Mouse', 'Souris Logitech', 0),
(5, 'https://placehold.co/600x400?text=Monitor', 'Écran Samsung', 0),
(6, 'https://placehold.co/600x400?text=Printer', 'Imprimante HP', 0),
(7, 'https://placehold.co/600x400?text=Chair', 'Chaise de bureau', 0),
(8, 'https://placehold.co/600x400?text=Desk', 'Bureau professionnel', 0),
(9, 'https://placehold.co/600x400?text=USB', 'Clé USB', 0),
(10, 'https://placehold.co/600x400?text=Hard+Drive', 'Disque dur externe', 0);

-- ============================================================
-- 5. ADRESSES
-- ============================================================

INSERT INTO adresses (
    utilisateur_id, type, libelle, rue,
    ville, code_postal, pays, par_defaut
) VALUES
(2, 'livraison', 'Domicile', '15 rue Victor Hugo', 'Paris', '75001', 'FR', 1),
(2, 'facturation', 'Bureau', '20 avenue de la République', 'Paris', '75002', 'FR', 1),
(3, 'livraison', 'Domicile', '12 rue de Lyon', 'Lyon', '69001', 'FR', 1),
(4, 'livraison', 'Entreprise', '8 rue du Commerce', 'Marseille', '13001', 'FR', 1);

-- ============================================================
-- 6. COMMANDES
-- ============================================================

INSERT INTO commandes (
    id, reference, utilisateur_id, statut,
    total_ht, total_tva, total_ttc, note
) VALUES
(1, 'CMD-2026-0001', 2, 'confirmee',
 970.00, 194.00, 1164.00, 'Commande confirmée.'),

(2, 'CMD-2026-0002', 3, 'expediee',
 250.00, 50.00, 300.00, 'Commande expédiée.'),

(3, 'CMD-2026-0003', 4, 'en_attente',
 250.00, 50.00, 300.00, 'En attente de validation.'),

(4, 'CMD-2026-0004', 2, 'annulee',
 180.00, 36.00, 216.00, 'Commande annulée.');

-- ============================================================
-- 7. LIGNES DE COMMANDE
-- ============================================================

INSERT INTO lignes_commande (
    commande_id, produit_id, quantite,
    prix_unitaire, taux_tva, total_ligne
) VALUES
-- Commande 1 : Jean
(1, 1, 2, 450.00, 20, 900.00),
(1, 3, 2, 35.00, 20, 70.00),

-- Commande 2 : Marie
(2, 5, 2, 125.00, 20, 250.00),

-- Commande 3 : Pierre
(3, 5, 2, 125.00, 20, 250.00),

-- Commande 4 : Jean
(4, 8, 1, 180.00, 20, 180.00);

-- ============================================================
-- 8. MOUVEMENTS DE STOCK
-- ============================================================

INSERT INTO mouvements_stock (
    produit_id, delta, raison, utilisateur_id
) VALUES
(1, 50, 'approvisionnement', 1),
(2, 25, 'approvisionnement', 1),
(3, 120, 'approvisionnement', 1),
(4, 200, 'approvisionnement', 1),
(5, 35, 'approvisionnement', 1),
(6, 15, 'approvisionnement', 1),
(1, -2, 'commande', 1),
(3, -2, 'commande', 1),
(5, -4, 'commande', 1),
(8, -1, 'commande', 1);

COMMIT;

-- ============================================================
-- FIN DU SEED
-- ============================================================
