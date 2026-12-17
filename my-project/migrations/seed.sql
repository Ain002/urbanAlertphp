-- ============================================================
-- seed.sql
-- Jeu de démonstration aligné sur la base SQLite du grossiste.
-- À exécuter après php runway migrate, uniquement en développement.
-- Les deux comptes utilisent le mot de passe « test ».
-- ============================================================

BEGIN TRANSACTION;

INSERT OR IGNORE INTO utilisateurs (
    id, email, mot_de_passe_hash, nom, role_id,
    email_verifie, actif, tentatives_echec, cree_le, maj_le
) VALUES
(1, 'admin@grossiste.test', '$2y$10$VxfV988xYfm5B5w1BN8JG.Q55XLMIAC0miH9gV.sGCvZw3H7NaDau',
 'Administrateur de test', 1, 1, 1, 0, '2026-12-17 18:07:01', '2026-12-17 18:07:01'),
(2, 'client@grossiste.test', '$2y$10$VxfV988xYfm5B5w1BN8JG.Q55XLMIAC0miH9gV.sGCvZw3H7NaDau',
 'Client de test', 2, 0, 1, 0, '2026-12-17 18:11:01', '2026-12-17 18:11:01'),
(3, 'gestionnaire@grossiste.test', '$2y$10$VxfV988xYfm5B5w1BN8JG.Q55XLMIAC0miH9gV.sGCvZw3H7NaDau',
 'Gestionnaire de test', 3, 1, 1, 0, '2026-12-17 18:11:01', '2026-12-17 18:11:01');

INSERT OR IGNORE INTO categories (id, nom, slug, parent_id, active) VALUES
(1, 'Informatique', 'informatique', NULL, 1),
(2, 'Ordinateurs', 'ordinateurs', 1, 1),
(3, 'Périphériques', 'peripheriques', 1, 1),
(4, 'Électronique', 'electronique', NULL, 1),
(5, 'Maison et bureau', 'maison-bureau', NULL, 1),
(6, 'Accessoires', 'accessoires', NULL, 1),
(7, 'Alimentation et boissons', 'alimentation-boissons', NULL, 1);

INSERT OR IGNORE INTO produits (
    id, reference, nom, description, categorie_id,
    prix_ht, taux_tva, stock, quantite_mini, actif, cree_le, maj_le
) VALUES
(1, 'TEST-001', 'Café en grains, carton 6 × 1 kg',
 'Carton de six sachets de café en grains.', 7, 13.50, 5.5, 40, 2, 1,
 '2026-12-17 18:07:01', '2026-12-17 18:07:01'),
(2, 'TEST-002', 'Papier A4, lot de 5 ramettes',
 'Papier blanc 80 g/m² pour imprimante et photocopieur.', 5, 24.90, 20, 50, 2, 1,
 '2026-12-17 18:07:01', '2026-12-17 18:07:01'),
(3, 'TEST-003', 'Ampoules LED, carton de 10',
 'Ampoules LED blanc chaud, culot E27.', 4, 19.90, 20, 25, 2, 1,
 '2026-12-17 18:07:01', '2026-12-17 18:07:01'),
(4, 'TEST-004', 'Bouteilles isothermes, lot de 12',
 'Bouteilles réutilisables en acier inoxydable.', 6, 36.00, 20, 28, 2, 1,
 '2026-12-17 18:07:01', '2026-12-17 18:07:01');

INSERT OR IGNORE INTO commandes (
    id, reference, utilisateur_id, statut_id,
    total_ht, total_tva, total_ttc, note, cree_le, maj_le
) VALUES
(1, 'CMD-2026-EB83BBD913', 2, 1, 72.00, 14.40, 86.40, '',
 '2026-12-17 19:01:50', '2026-12-17 19:01:50');

INSERT OR IGNORE INTO lignes_commande (
    id, commande_id, produit_id, quantite, prix_unitaire, taux_tva, total_ligne
) VALUES (1, 1, 4, 2, 36.00, 20, 72.00);

INSERT OR IGNORE INTO mouvements_stock (
    id, produit_id, delta, raison, utilisateur_id, cree_le
) VALUES (1, 4, -2, 'commande', 2, '2026-12-17 19:01:50');

COMMIT;
