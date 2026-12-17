-- ============================================================
-- schema.sql — Site de grossiste (FlightPHP + SQLite)
-- Noms de tables et colonnes en français.
-- À exécuter une seule fois.
-- ============================================================

PRAGMA foreign_keys = ON;

-- ------------------------------------------------------------
-- BESOIN 1 : AUTHENTIFICATION
-- Le mot de passe n'est JAMAIS stocké en clair (hash uniquement).
-- ------------------------------------------------------------
CREATE TABLE utilisateurs (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    email               TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe_hash   TEXT    NOT NULL,             -- bcrypt/argon2, jamais en clair
    nom                 TEXT    NOT NULL,
    role_id             INTEGER NOT NULL DEFAULT 2,   -- 1=admin, 2=client
    email_verifie       INTEGER NOT NULL DEFAULT 0,   -- 0/1
    actif               INTEGER NOT NULL DEFAULT 1,   -- 0/1
    tentatives_echec    INTEGER NOT NULL DEFAULT 0,   -- limite de tentatives
    verrouille_jusqu_a  DATETIME NULL,                -- verrouillage temporaire
    cree_le             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    maj_le              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- Réinitialisation de mot de passe (mot de passe oublié)
CREATE TABLE reinitialisations_mot_de_passe (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER NOT NULL,
    jeton_hash      TEXT    NOT NULL UNIQUE,          -- hash du jeton envoyé par e-mail
    expire_le       DATETIME NOT NULL,
    utilise_le      DATETIME NULL,
    cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- Vérification de l'adresse e-mail
CREATE TABLE verifications_email (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER NOT NULL,
    jeton_hash      TEXT    NOT NULL UNIQUE,
    expire_le       DATETIME NOT NULL,
    verifie_le      DATETIME NULL,
    cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- BESOIN 2 : AUTORISATION
-- Rôles + droits par action. Contrôle côté serveur obligatoire.
-- ------------------------------------------------------------
CREATE TABLE roles (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    nom     TEXT    NOT NULL UNIQUE,                  -- 'admin', 'client', 'gestionnaire'
    libelle TEXT    NOT NULL
);

-- Droits par action (ex: 'produit.creer', 'commande.voir')
CREATE TABLE permissions (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    code    TEXT    NOT NULL UNIQUE,                  -- 'produit.creer'
    libelle TEXT    NOT NULL
);

CREATE TABLE roles_permissions (
    role_id       INTEGER NOT NULL,
    permission_id INTEGER NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id)       REFERENCES roles(id)       ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- BESOIN 4 : LISTE (produits)
-- Tri, recherche, filtres, pagination -> index + LIMIT/OFFSET.
-- ------------------------------------------------------------
CREATE TABLE categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT    NOT NULL,
    slug        TEXT    NOT NULL UNIQUE,
    parent_id   INTEGER NULL,                         -- hiérarchie simple
    active      INTEGER NOT NULL DEFAULT 1,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE produits (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    reference      TEXT    NOT NULL UNIQUE,           -- référence grossiste
    nom            TEXT    NOT NULL,
    description    TEXT    NOT NULL DEFAULT '',
    categorie_id   INTEGER NULL,
    prix_ht        REAL    NOT NULL DEFAULT 0,        -- prix unitaire HT
    taux_tva       REAL    NOT NULL DEFAULT 20.0,     -- taux TVA (%)
    stock          INTEGER NOT NULL DEFAULT 0,
    quantite_mini  INTEGER NOT NULL DEFAULT 1,        -- quantité mini de commande
    actif          INTEGER NOT NULL DEFAULT 1,
    cree_le        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    maj_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE INDEX idx_produits_nom       ON produits(nom);
CREATE INDEX idx_produits_categorie ON produits(categorie_id);
CREATE INDEX idx_produits_actif     ON produits(actif);
CREATE INDEX idx_produits_reference ON produits(reference);

-- ------------------------------------------------------------
-- BESOIN 5 : DÉTAIL
-- Un produit = infos + données liées (images, historique).
-- ------------------------------------------------------------
CREATE TABLE images_produits (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id  INTEGER NOT NULL,
    url         TEXT    NOT NULL,
    alt         TEXT    NOT NULL DEFAULT '',
    position    INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
);

CREATE INDEX idx_images_produits_produit ON images_produits(produit_id);

-- Historique des mouvements de stock
CREATE TABLE mouvements_stock (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id      INTEGER NOT NULL,
    delta           INTEGER NOT NULL,                 -- +10 / -5
    raison          TEXT    NOT NULL,                 -- 'commande', 'ajustement', 'retour'
    utilisateur_id  INTEGER NULL,                     -- qui a fait le mouvement
    cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produit_id)     REFERENCES produits(id)     ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE INDEX idx_mouvements_stock_produit ON mouvements_stock(produit_id);

-- ------------------------------------------------------------
-- BESOIN 6 : FORMULAIRE (commandes)
-- Validation serveur obligatoire, double envoi évité (UNIQUE).
-- ------------------------------------------------------------
CREATE TABLE statuts_commande (
    id      INTEGER PRIMARY KEY,
    code    TEXT    NOT NULL UNIQUE,
    libelle TEXT    NOT NULL,
    CHECK (code IN ('en_attente', 'confirmee', 'expediee', 'annulee'))
);

INSERT INTO statuts_commande (id, code, libelle) VALUES
    (1, 'en_attente', 'En attente'),
    (2, 'confirmee',  'Confirmée'),
    (3, 'expediee',   'Expédiée'),
    (4, 'annulee',    'Annulée');

CREATE TABLE commandes (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    reference      TEXT    NOT NULL UNIQUE,           -- ex: 'CMD-2025-0001' (anti double envoi)
    utilisateur_id INTEGER NOT NULL,                  -- client grossiste
    statut_id      INTEGER NOT NULL DEFAULT 1,
    total_ht       REAL    NOT NULL DEFAULT 0,
    total_tva      REAL    NOT NULL DEFAULT 0,
    total_ttc      REAL    NOT NULL DEFAULT 0,
    note           TEXT    NOT NULL DEFAULT '',
    cree_le        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    maj_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    FOREIGN KEY (statut_id) REFERENCES statuts_commande(id)
);

CREATE INDEX idx_commandes_utilisateur ON commandes(utilisateur_id);
CREATE INDEX idx_commandes_statut      ON commandes(statut_id);
CREATE INDEX idx_commandes_date        ON commandes(cree_le);

CREATE TABLE lignes_commande (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id   INTEGER NOT NULL,
    produit_id    INTEGER NOT NULL,
    quantite      INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire REAL    NOT NULL,                   -- prix figé au moment de la commande
    taux_tva      REAL    NOT NULL,
    total_ligne   REAL    NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id)  REFERENCES produits(id)  ON DELETE RESTRICT
);

CREATE INDEX idx_lignes_commande_commande ON lignes_commande(commande_id);
CREATE INDEX idx_lignes_commande_produit  ON lignes_commande(produit_id);

-- Adresses de livraison / facturation
CREATE TABLE adresses (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER NOT NULL,
    type            TEXT    NOT NULL DEFAULT 'livraison', -- 'livraison' | 'facturation'
    libelle         TEXT    NOT NULL DEFAULT '',
    rue             TEXT    NOT NULL,
    ville           TEXT    NOT NULL,
    code_postal     TEXT    NOT NULL,
    pays            TEXT    NOT NULL DEFAULT 'FR',
    par_defaut      INTEGER NOT NULL DEFAULT 0,
    cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE INDEX idx_adresses_utilisateur ON adresses(utilisateur_id);

-- ------------------------------------------------------------
-- DONNÉES INITIALES (rôles + droits de base)
-- ------------------------------------------------------------
INSERT INTO roles (id, nom, libelle) VALUES
    (1, 'admin',  'Administrateur'),
    (2, 'client', 'Client grossiste'),
    (3, 'gestionnaire', 'Gestionnaire');

INSERT INTO permissions (code, libelle) VALUES
    ('produit.voir',     'Voir les produits'),
    ('produit.creer',    'Créer un produit'),
    ('produit.modifier', 'Modifier un produit'),
    ('produit.supprimer','Supprimer un produit'),
    ('commande.voir',    'Voir ses commandes'),
    ('commande.gerer',   'Gérer toutes les commandes'),
    ('utilisateur.gerer','Gérer les utilisateurs'),
    ('chiffre_affaires.voir', 'Voir le chiffre d’affaires');

-- Admin : tous les droits
INSERT INTO roles_permissions (role_id, permission_id)
    SELECT 1, id FROM permissions;

-- Client : consultation + commandes
INSERT INTO roles_permissions (role_id, permission_id)
    SELECT 2, id FROM permissions WHERE code IN ('produit.voir', 'commande.voir');

-- Gestionnaires : suivi financier et gestion de toutes les commandes.
INSERT INTO roles_permissions (role_id, permission_id)
    SELECT 3, id FROM permissions
    WHERE code IN ('commande.voir', 'commande.gerer', 'chiffre_affaires.voir');