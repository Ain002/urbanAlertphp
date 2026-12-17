INSERT OR IGNORE INTO roles (id, nom, libelle)
VALUES (3, 'gestionnaire', 'Gestionnaire');

INSERT OR IGNORE INTO permissions (code, libelle)
VALUES ('chiffre_affaires.voir', 'Voir le chiffre d’affaires');

INSERT OR IGNORE INTO roles_permissions (role_id, permission_id)
SELECT 1, id FROM permissions WHERE code = 'chiffre_affaires.voir';

INSERT OR IGNORE INTO roles_permissions (role_id, permission_id)
SELECT 3, id FROM permissions
WHERE code IN ('commande.voir', 'commande.gerer', 'chiffre_affaires.voir');
