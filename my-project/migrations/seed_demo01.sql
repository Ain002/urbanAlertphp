-- Données fictives de démonstration avec comptes locaux de test.

INSERT OR IGNORE INTO commune (id, nom, devise)
VALUES ('demo-commune-urbanalert', 'Commune de démonstration', 'MGA');

INSERT OR IGNORE INTO quartier (id, commune_id, nom)
VALUES ('demo-quartier-central', 'demo-commune-urbanalert', 'Quartier central');

INSERT OR IGNORE INTO type_probleme (code, libelle)
VALUES ('demo-voirie', 'Voirie - démonstration');

INSERT OR IGNORE INTO statut_probleme (code, libelle, ordre, est_final)
SELECT 'demo-signale', 'Signalé - démonstration', COALESCE(MAX(ordre), 0) + 1, 0
FROM statut_probleme;

INSERT OR IGNORE INTO statut_probleme (code, libelle, ordre, est_final)
SELECT 'demo-en-cours', 'En cours - démonstration', COALESCE(MAX(ordre), 0) + 1, 0
FROM statut_probleme;

-- Comptes d'essai locaux uniquement : mot de passe commun = UrbanAlert-Demo-2026!
INSERT OR IGNORE INTO compte (id, utilisateur, mdp_hash, nom, role, commune_id, actif)
VALUES
    ('demo-compte-citoyen', 'demo_citoyen', '$2y$10$DkYVegq1llRdhTmkO66Jtev/eTd8HSJWZHUY18uCn5wMdaIAF0MKO', 'Citoyen de test', 'citoyen', 'demo-commune-urbanalert', 1),
    ('demo-compte-consultant', 'demo_consultant', '$2y$10$DkYVegq1llRdhTmkO66Jtev/eTd8HSJWZHUY18uCn5wMdaIAF0MKO', 'Consultant de test', 'consultant', 'demo-commune-urbanalert', 1),
    ('demo-compte-gestionnaire', 'demo_gestionnaire', '$2y$10$DkYVegq1llRdhTmkO66Jtev/eTd8HSJWZHUY18uCn5wMdaIAF0MKO', 'Gestionnaire de test', 'gestionnaire', 'demo-commune-urbanalert', 1),
    ('demo-compte-administrateur', 'demo_administrateur', '$2y$10$DkYVegq1llRdhTmkO66Jtev/eTd8HSJWZHUY18uCn5wMdaIAF0MKO', 'Administrateur de test', 'administrateur', 'demo-commune-urbanalert', 1),
    ('demo-compte-prestataire', 'demo_prestataire', '$2y$10$DkYVegq1llRdhTmkO66Jtev/eTd8HSJWZHUY18uCn5wMdaIAF0MKO', 'Prestataire de test', 'prestataire', 'demo-commune-urbanalert', 1);

INSERT OR IGNORE INTO compte (id, utilisateur, mdp_hash, nom, role, commune_id, actif)
VALUES (
    'demo-compte-inactif',
    'demo_citoyen_inactif',
    '!disabled-demo-account!',
    'Compte fictif inactif',
    'citoyen',
    'demo-commune-urbanalert',
    0
);

INSERT OR IGNORE INTO probleme (
    id, commune_id, type_probleme_code, titre,
    latitude, longitude, statut_code
)
VALUES (
    'demo-probleme-voirie',
    'demo-commune-urbanalert',
    'demo-voirie',
    'Nid-de-poule de démonstration',
    -18.8792,
    47.5079,
    'demo-signale'
);

INSERT OR IGNORE INTO signalement (
    id, probleme_id, auteur_id, type_probleme_code,
    description, latitude, longitude, visibilite
)
VALUES (
    'demo-signalement-voirie',
    'demo-probleme-voirie',
    'demo-compte-inactif',
    'demo-voirie',
    'Signalement fictif pour tester l’affichage public.',
    -18.8792,
    47.5079,
    'publie'
);

INSERT OR IGNORE INTO signalement_probleme (signalement_id, probleme_id)
VALUES ('demo-signalement-voirie', 'demo-probleme-voirie');
