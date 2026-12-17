INSERT OR IGNORE INTO categories (id, nom, slug, parent_id, active) VALUES
    (1, 'Informatique', 'informatique', NULL, 1),
    (2, 'Ordinateurs', 'ordinateurs', 1, 1),
    (3, 'Périphériques', 'peripheriques', 1, 1),
    (4, 'Électronique', 'electronique', NULL, 1),
    (5, 'Maison et bureau', 'maison-bureau', NULL, 1),
    (6, 'Accessoires', 'accessoires', NULL, 1),
    (7, 'Alimentation et boissons', 'alimentation-boissons', NULL, 1);

UPDATE produits
SET categorie_id = (SELECT id FROM categories WHERE slug = 'alimentation-boissons')
WHERE reference = 'TEST-001';

UPDATE produits
SET categorie_id = (SELECT id FROM categories WHERE slug = 'maison-bureau')
WHERE reference = 'TEST-002';

UPDATE produits
SET categorie_id = (SELECT id FROM categories WHERE slug = 'electronique')
WHERE reference = 'TEST-003';

UPDATE produits
SET categorie_id = (SELECT id FROM categories WHERE slug = 'accessoires')
WHERE reference = 'TEST-004';
