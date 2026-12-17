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

ALTER TABLE commandes RENAME TO commandes_legacy;

CREATE TABLE commandes (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    reference      TEXT    NOT NULL UNIQUE,
    utilisateur_id INTEGER NOT NULL,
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

INSERT INTO commandes (
    id, reference, utilisateur_id, statut_id,
    total_ht, total_tva, total_ttc, note, cree_le, maj_le
)
SELECT commandes_legacy.id, commandes_legacy.reference, commandes_legacy.utilisateur_id,
       statuts_commande.id, commandes_legacy.total_ht, commandes_legacy.total_tva,
       commandes_legacy.total_ttc, commandes_legacy.note, commandes_legacy.cree_le,
       commandes_legacy.maj_le
FROM commandes_legacy
LEFT JOIN statuts_commande ON statuts_commande.code = commandes_legacy.statut;

CREATE TABLE lignes_commande_nouvelles (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id   INTEGER NOT NULL,
    produit_id    INTEGER NOT NULL,
    quantite      INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire REAL    NOT NULL,
    taux_tva      REAL    NOT NULL,
    total_ligne   REAL    NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id)  REFERENCES produits(id)  ON DELETE RESTRICT
);

INSERT INTO lignes_commande_nouvelles (
    id, commande_id, produit_id, quantite, prix_unitaire, taux_tva, total_ligne
)
SELECT id, commande_id, produit_id, quantite, prix_unitaire, taux_tva, total_ligne
FROM lignes_commande;

DROP TABLE lignes_commande;
ALTER TABLE lignes_commande_nouvelles RENAME TO lignes_commande;
DROP TABLE commandes_legacy;

CREATE INDEX idx_commandes_utilisateur ON commandes(utilisateur_id);
CREATE INDEX idx_commandes_statut      ON commandes(statut_id);
CREATE INDEX idx_commandes_date        ON commandes(cree_le);
CREATE INDEX idx_lignes_commande_commande ON lignes_commande(commande_id);
CREATE INDEX idx_lignes_commande_produit  ON lignes_commande(produit_id);
