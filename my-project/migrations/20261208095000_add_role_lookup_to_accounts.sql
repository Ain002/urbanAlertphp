-- sqlite-table-rebuild
CREATE TABLE IF NOT EXISTS roles (
    id      TEXT NOT NULL PRIMARY KEY,
    libelle TEXT NOT NULL UNIQUE
);

INSERT OR IGNORE INTO roles (id, libelle) VALUES
    ('citoyen', 'Citoyen'),
    ('consultant', 'Consultant'),
    ('gestionnaire', 'Gestionnaire'),
    ('administrateur', 'Administrateur'),
    ('prestataire', 'Prestataire');

CREATE TABLE compte_new (
    id                      TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    utilisateur             TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    mdp_hash                TEXT    NOT NULL,
    nom                     TEXT    NOT NULL,
    prenom                  TEXT,
    email                   TEXT    UNIQUE COLLATE NOCASE,
    telephone               TEXT,
    role                    TEXT    NOT NULL REFERENCES roles (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    commune_id              TEXT    REFERENCES commune (id) ON DELETE RESTRICT,
    actif                   INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),
    date_creation           INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    date_derniere_connexion INTEGER,
    CHECK (role NOT IN ('gestionnaire','administrateur') OR commune_id IS NOT NULL)
);

INSERT INTO compte_new (
    id, utilisateur, mdp_hash, nom, prenom, email, telephone,
    role, commune_id, actif, date_creation, date_derniere_connexion
)
SELECT
    id, utilisateur, mdp_hash, nom, prenom, email, telephone,
    role, commune_id, actif, date_creation, date_derniere_connexion
FROM compte;

DROP INDEX IF EXISTS idx_compte_commune;
DROP INDEX IF EXISTS idx_compte_role;

ALTER TABLE compte RENAME TO compte_old;
ALTER TABLE compte_new RENAME TO compte;
DROP TABLE compte_old;

CREATE INDEX IF NOT EXISTS idx_compte_commune ON compte (commune_id);
CREATE INDEX IF NOT EXISTS idx_compte_role ON compte (role);
