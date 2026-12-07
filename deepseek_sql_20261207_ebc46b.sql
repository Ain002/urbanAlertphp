-- =====================================================================
-- UrbanAlert - schéma SQLite v2
-- Conventions :
--   * ids   : TEXT hexadécimal généré par SQLite (randomblob) si non fournis
--   * dates : INTEGER = timestamp Unix en secondes, UTC
--   * montants : INTEGER en Ariary (MGA). Pas de sous-unité : 150000 = 150 000 Ar.
--   * booléens : INTEGER 0/1
-- À exécuter une fois pour créer la base.
-- IMPORTANT : "PRAGMA foreign_keys = ON" est à refaire à CHAQUE connexion PDO.
-- =====================================================================

PRAGMA foreign_keys = ON;
PRAGMA journal_mode = WAL;

-- ---------------------------------------------------------------------
-- 1. Communes et quartiers
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS commune (
    id            TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    nom           TEXT    NOT NULL,
    devise        TEXT    NOT NULL DEFAULT 'MGA',
    date_creation INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER))
);

CREATE TABLE IF NOT EXISTS quartier (
    id         TEXT NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    commune_id TEXT NOT NULL REFERENCES commune (id) ON DELETE RESTRICT,
    nom        TEXT NOT NULL,
    UNIQUE (commune_id, nom)
);

-- ---------------------------------------------------------------------
-- 2. Comptes
--    Rôles : citoyen (inscription libre), consultant, gestionnaire,
--            administrateur (gestion des comptes uniquement), prestataire.
--    Le "visiteur" n'a pas de compte : il n'existe pas en base.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS compte (
    id                      TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    utilisateur             TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    mdp_hash                TEXT    NOT NULL,
    nom                     TEXT    NOT NULL,
    prenom                  TEXT,
    email                   TEXT    UNIQUE COLLATE NOCASE,
    telephone               TEXT,
    role                    TEXT    NOT NULL
                            CHECK (role IN ('citoyen','consultant','gestionnaire','administrateur','prestataire')),
    commune_id              TEXT    REFERENCES commune (id) ON DELETE RESTRICT,
    actif                   INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),
    date_creation           INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    date_derniere_connexion INTEGER,
    -- un employé (gestionnaire/administrateur) appartient obligatoirement à une commune
    CHECK (role NOT IN ('gestionnaire','administrateur') OR commune_id IS NOT NULL)
);

-- ---------------------------------------------------------------------
-- 3. Référentiels
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS type_probleme (
    code    TEXT NOT NULL PRIMARY KEY,
    libelle TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS statut_probleme (
    code      TEXT    NOT NULL PRIMARY KEY,
    libelle   TEXT    NOT NULL,
    ordre     INTEGER NOT NULL UNIQUE,
    est_final INTEGER NOT NULL DEFAULT 0 CHECK (est_final IN (0,1))
);

CREATE TABLE IF NOT EXISTS type_consequence (
    code    TEXT NOT NULL PRIMARY KEY,
    libelle TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS specialite (
    code    TEXT NOT NULL PRIMARY KEY,
    libelle TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS consultant_specialite (
    compte_id       TEXT NOT NULL REFERENCES compte (id)      ON DELETE CASCADE,
    specialite_code TEXT NOT NULL REFERENCES specialite (code) ON DELETE RESTRICT,
    PRIMARY KEY (compte_id, specialite_code)
);

-- Périmètre d'intervention des consultants (N-N avec commune).
-- Distinct de compte.commune_id qui reste le rattachement RH.
CREATE TABLE IF NOT EXISTS consultant_commune (
    compte_id  TEXT NOT NULL REFERENCES compte (id)  ON DELETE CASCADE,
    commune_id TEXT NOT NULL REFERENCES commune (id) ON DELETE CASCADE,
    PRIMARY KEY (compte_id, commune_id)
);

-- Prestataire : entreprise/artisan amené sur place par un consultant,
-- qui en est responsable. Peut avoir 0 ou 1 compte de connexion
-- (artisan non informatisé = pas de compte).
CREATE TABLE IF NOT EXISTS prestataire (
    id            TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    nom           TEXT    NOT NULL,
    telephone     TEXT,
    email         TEXT,
    adresse       TEXT,
    consultant_id TEXT    NOT NULL REFERENCES compte (id) ON DELETE RESTRICT,
    compte_id     TEXT    REFERENCES compte (id) ON DELETE SET NULL,
    actif         INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),
    date_creation INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER))
);

-- Un compte = au plus un prestataire
CREATE UNIQUE INDEX IF NOT EXISTS uq_prestataire_compte
    ON prestataire (compte_id) WHERE compte_id IS NOT NULL;

-- ---------------------------------------------------------------------
-- 4. Problème collectif
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS probleme (
    id                  TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    commune_id          TEXT    NOT NULL REFERENCES commune (id)         ON DELETE RESTRICT,
    type_probleme_code  TEXT    NOT NULL REFERENCES type_probleme (code) ON DELETE RESTRICT,
    titre               TEXT,
    latitude            REAL    NOT NULL CHECK (latitude  BETWEEN  -90 AND  90),
    longitude           REAL    NOT NULL CHECK (longitude BETWEEN -180 AND 180),
    statut_code         TEXT    NOT NULL DEFAULT 'signale'
                        REFERENCES statut_probleme (code) ON DELETE RESTRICT,
    date_creation       INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    date_maj            INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER))
);

-- ---------------------------------------------------------------------
-- 5. Signalement individuel
--    Modération APRÈS COUP : visibilité 'publie' par défaut.
--    L'auteur peut modifier / supprimer son signalement.
--    Si le problème devient vide, l'appli le supprime (les interventions
--    en cours bloquent la suppression via la FK RESTRICT).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS signalement (
    id                 TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    probleme_id        TEXT    NOT NULL REFERENCES probleme (id)       ON DELETE RESTRICT,
    auteur_id          TEXT    NOT NULL REFERENCES compte (id)         ON DELETE RESTRICT,
    type_probleme_code TEXT    NOT NULL REFERENCES type_probleme (code) ON DELETE RESTRICT,
    description        TEXT    CHECK (description IS NULL OR length(trim(description)) > 0),
    latitude           REAL    NOT NULL CHECK (latitude  BETWEEN  -90 AND  90),
    longitude          REAL    NOT NULL CHECK (longitude BETWEEN -180 AND 180),
    visibilite         TEXT    NOT NULL DEFAULT 'publie'
                       CHECK (visibilite IN ('en_attente','publie','masque')),
    modere_par         TEXT    REFERENCES compte (id) ON DELETE SET NULL,
    date_moderation    INTEGER,
    motif_moderation   TEXT,
    date_creation      INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER))
);

-- ---------------------------------------------------------------------
-- 6. Historique des statuts du problème
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS historique_statut_probleme (
    id              TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    probleme_id     TEXT    NOT NULL REFERENCES probleme (id)          ON DELETE CASCADE,
    statut_code     TEXT    NOT NULL REFERENCES statut_probleme (code) ON DELETE RESTRICT,
    date_changement INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    auteur_id       TEXT    REFERENCES compte (id) ON DELETE SET NULL,
    motif           TEXT
);

-- ---------------------------------------------------------------------
-- 7. Commentaires
--    Règles applicatives : public = citoyens + prestataires,
--    interne = employés (consultant/gestionnaire/administrateur).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS commentaire (
    id            TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    probleme_id   TEXT    NOT NULL REFERENCES probleme (id) ON DELETE CASCADE,
    auteur_id     TEXT    REFERENCES compte (id) ON DELETE SET NULL,
    texte         TEXT    NOT NULL CHECK (length(trim(texte)) > 0),
    visibilite    TEXT    NOT NULL DEFAULT 'interne' CHECK (visibilite IN ('public','interne')),
    date_creation INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER))
);

-- ---------------------------------------------------------------------
-- 8. Conséquences
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS consequence (
    id                     TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    probleme_id            TEXT    NOT NULL REFERENCES probleme (id)           ON DELETE CASCADE,
    type_consequence_code  TEXT    NOT NULL REFERENCES type_consequence (code) ON DELETE RESTRICT,
    description            TEXT,
    date_debut             INTEGER NOT NULL,
    date_fin_prevue        INTEGER,
    date_fin_reelle        INTEGER,
    publique               INTEGER NOT NULL DEFAULT 1 CHECK (publique IN (0,1)),
    date_creation          INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    date_maj               INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    CHECK (date_fin_prevue IS NULL OR date_fin_prevue >= date_debut),
    CHECK (date_fin_reelle IS NULL OR date_fin_reelle >= date_debut)
);

CREATE TABLE IF NOT EXISTS consequence_quartier (
    consequence_id TEXT NOT NULL REFERENCES consequence (id) ON DELETE CASCADE,
    quartier_id    TEXT NOT NULL REFERENCES quartier (id)    ON DELETE RESTRICT,
    PRIMARY KEY (consequence_id, quartier_id)
);

-- ---------------------------------------------------------------------
-- 9. Interventions et devis
--    Une intervention peut être assignée à un prestataire identifié.
--    Un problème peut avoir plusieurs interventions.
--    Chaque intervention a au plus UN devis actif à la fois.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS intervention (
    id                 TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    probleme_id        TEXT    NOT NULL REFERENCES probleme (id)     ON DELETE RESTRICT,
    specialite_code    TEXT    NOT NULL REFERENCES specialite (code) ON DELETE RESTRICT,
    description_besoin TEXT    NOT NULL,
    consultant_id      TEXT    NOT NULL REFERENCES compte (id)       ON DELETE RESTRICT,
    prestataire_id     TEXT    REFERENCES prestataire (id)           ON DELETE RESTRICT,
    demande_par        TEXT    REFERENCES compte (id) ON DELETE SET NULL,
    statut             TEXT    NOT NULL DEFAULT 'demandee'
                       CHECK (statut IN ('demandee','evaluee','planifiee','en_cours','terminee','annulee')),
    rapport_consultant TEXT,
    date_visite        INTEGER,
    date_debut_prevue  INTEGER,
    date_fin_prevue    INTEGER,
    date_fin_reelle    INTEGER,
    publique           INTEGER NOT NULL DEFAULT 0 CHECK (publique IN (0,1)),
    date_demande       INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    date_maj           INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    CHECK (date_fin_prevue IS NULL OR date_debut_prevue IS NULL OR date_fin_prevue >= date_debut_prevue)
);

-- devis.redige_par :
--   * compte du prestataire, quand le prestataire a un compte_id
--   * sinon le consultant responsable (prestataire non informatisé)
-- Imposé par trg_devis_redacteur.
CREATE TABLE IF NOT EXISTS devis (
    id               TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    intervention_id  TEXT    NOT NULL REFERENCES intervention (id) ON DELETE RESTRICT,
    prestataire_id   TEXT    NOT NULL REFERENCES prestataire (id)  ON DELETE RESTRICT,
    redige_par       TEXT    NOT NULL REFERENCES compte (id)       ON DELETE RESTRICT,
    reference        TEXT,
    objet            TEXT    NOT NULL,
    montant_ht       INTEGER NOT NULL CHECK (montant_ht >= 0),
    taux_tva         REAL    NOT NULL DEFAULT 20 CHECK (taux_tva BETWEEN 0 AND 100),
    date_validite    INTEGER,
    statut           TEXT    NOT NULL DEFAULT 'brouillon'
                     CHECK (statut IN ('brouillon','cree','valide','refuse','annule')),
    date_creation    INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    date_maj         INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER))
);

CREATE TABLE IF NOT EXISTS historique_devis (
    id              TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    devis_id        TEXT    NOT NULL REFERENCES devis (id) ON DELETE CASCADE,
    statut          TEXT    NOT NULL CHECK (statut IN ('brouillon','cree','valide','refuse','annule')),
    date_changement INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    auteur_id       TEXT    REFERENCES compte (id) ON DELETE SET NULL,
    motif           TEXT
);

-- ---------------------------------------------------------------------
-- 10. Pièces jointes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS piece_jointe (
    id             TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    signalement_id TEXT    REFERENCES signalement (id) ON DELETE CASCADE,
    devis_id       TEXT    REFERENCES devis (id)       ON DELETE CASCADE,
    chemin         TEXT    NOT NULL UNIQUE,
    nom_original   TEXT,
    mime_type      TEXT    NOT NULL,
    taille_octets  INTEGER NOT NULL CHECK (taille_octets > 0),
    ajoute_par     TEXT    REFERENCES compte (id) ON DELETE SET NULL,
    date_ajout     INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    CHECK ((signalement_id IS NOT NULL) + (devis_id IS NOT NULL) = 1)
);

-- ---------------------------------------------------------------------
-- 11. Notifications
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notification (
    id            TEXT    NOT NULL PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))),
    compte_id     TEXT    NOT NULL REFERENCES compte (id)  ON DELETE CASCADE,
    probleme_id   TEXT    REFERENCES probleme (id)         ON DELETE CASCADE,
    type          TEXT    NOT NULL CHECK (type IN ('changement_statut','consequence','commentaire','autre')),
    message       TEXT    NOT NULL,
    date_creation INTEGER NOT NULL DEFAULT (CAST(strftime('%s','now') AS INTEGER)),
    date_lecture  INTEGER
);

-- ---------------------------------------------------------------------
-- 12. Index
-- ---------------------------------------------------------------------
CREATE INDEX IF NOT EXISTS idx_compte_commune             ON compte (commune_id);
CREATE INDEX IF NOT EXISTS idx_compte_role                ON compte (role);
CREATE INDEX IF NOT EXISTS idx_consultant_commune_commune ON consultant_commune (commune_id);
CREATE INDEX IF NOT EXISTS idx_prestataire_consultant     ON prestataire (consultant_id);
-- uq_prestataire_compte déjà créé plus haut

CREATE INDEX IF NOT EXISTS idx_probleme_commune_statut    ON probleme (commune_id, statut_code);
CREATE INDEX IF NOT EXISTS idx_probleme_type              ON probleme (type_probleme_code);
CREATE INDEX IF NOT EXISTS idx_probleme_date_maj          ON probleme (date_maj);
CREATE INDEX IF NOT EXISTS idx_probleme_coord             ON probleme (latitude, longitude);

CREATE INDEX IF NOT EXISTS idx_signalement_probleme       ON signalement (probleme_id);
CREATE INDEX IF NOT EXISTS idx_signalement_auteur         ON signalement (auteur_id, date_creation);
CREATE INDEX IF NOT EXISTS idx_signalement_visibilite     ON signalement (visibilite, date_creation);

CREATE INDEX IF NOT EXISTS idx_hist_probleme_date         ON historique_statut_probleme (probleme_id, date_changement);
CREATE INDEX IF NOT EXISTS idx_commentaire_probleme_date  ON commentaire (probleme_id, date_creation);
CREATE INDEX IF NOT EXISTS idx_consequence_probleme       ON consequence (probleme_id);
CREATE INDEX IF NOT EXISTS idx_consequence_periode        ON consequence (date_debut, date_fin_reelle);
CREATE INDEX IF NOT EXISTS idx_conseq_quartier_quartier   ON consequence_quartier (quartier_id);
CREATE INDEX IF NOT EXISTS idx_quartier_commune           ON quartier (commune_id);

CREATE INDEX IF NOT EXISTS idx_intervention_probleme      ON intervention (probleme_id);
CREATE INDEX IF NOT EXISTS idx_intervention_consultant    ON intervention (consultant_id, statut);
CREATE INDEX IF NOT EXISTS idx_intervention_prestataire   ON intervention (prestataire_id, statut);
CREATE INDEX IF NOT EXISTS idx_devis_intervention         ON devis (intervention_id);
CREATE INDEX IF NOT EXISTS idx_devis_prestataire          ON devis (prestataire_id);
CREATE INDEX IF NOT EXISTS idx_hist_devis                 ON historique_devis (devis_id, date_changement);
CREATE INDEX IF NOT EXISTS idx_piece_signalement          ON piece_jointe (signalement_id);
CREATE INDEX IF NOT EXISTS idx_piece_devis                ON piece_jointe (devis_id);
CREATE INDEX IF NOT EXISTS idx_notification_compte        ON notification (compte_id, date_lecture, date_creation);

CREATE UNIQUE INDEX IF NOT EXISTS uq_devis_actif_par_intervention
    ON devis (intervention_id)
    WHERE statut IN ('brouillon','cree','valide');

-- ---------------------------------------------------------------------
-- 13. Triggers
-- ---------------------------------------------------------------------

-- 13.1 Première ligne d'historique à la création du problème
CREATE TRIGGER IF NOT EXISTS trg_probleme_statut_initial
AFTER INSERT ON probleme
BEGIN
    INSERT INTO historique_statut_probleme (probleme_id, statut_code, date_changement)
    VALUES (NEW.id, NEW.statut_code, NEW.date_creation);
END;

-- 13.2 Statut "bloque" : motif obligatoire
CREATE TRIGGER IF NOT EXISTS trg_hist_probleme_motif_bloque
BEFORE INSERT ON historique_statut_probleme
WHEN NEW.statut_code = 'bloque' AND (NEW.motif IS NULL OR length(trim(NEW.motif)) = 0)
BEGIN
    SELECT RAISE(ABORT, 'Un motif est obligatoire pour le statut bloque');
END;

-- 13.3 Historique -> statut courant du problème
CREATE TRIGGER IF NOT EXISTS trg_hist_probleme_sync
AFTER INSERT ON historique_statut_probleme
BEGIN
    UPDATE probleme
       SET statut_code = NEW.statut_code,
           date_maj    = NEW.date_changement
     WHERE id = NEW.probleme_id;
END;

-- 13.4 Historique -> notification aux auteurs des signalements non masqués
CREATE TRIGGER IF NOT EXISTS trg_hist_probleme_notifier
AFTER INSERT ON historique_statut_probleme
BEGIN
    INSERT INTO notification (compte_id, probleme_id, type, message)
    SELECT DISTINCT s.auteur_id, NEW.probleme_id, 'changement_statut',
           'Le statut de votre signalement est maintenant : ' ||
           (SELECT libelle FROM statut_probleme WHERE code = NEW.statut_code)
      FROM signalement s
     WHERE s.probleme_id = NEW.probleme_id
       AND s.visibilite <> 'masque';
END;

-- 13.5 Conséquences -> date_maj du problème
CREATE TRIGGER IF NOT EXISTS trg_consequence_ins_maj
AFTER INSERT ON consequence
BEGIN
    UPDATE probleme SET date_maj = CAST(strftime('%s','now') AS INTEGER)
     WHERE id = NEW.probleme_id;
END;

CREATE TRIGGER IF NOT EXISTS trg_consequence_upd_maj
AFTER UPDATE ON consequence
BEGIN
    UPDATE probleme SET date_maj = CAST(strftime('%s','now') AS INTEGER)
     WHERE id = NEW.probleme_id;
END;

-- 13.6 Devis : première ligne d'historique
CREATE TRIGGER IF NOT EXISTS trg_devis_statut_initial
AFTER INSERT ON devis
BEGIN
    INSERT INTO historique_devis (devis_id, statut, date_changement, auteur_id)
    VALUES (NEW.id, NEW.statut, NEW.date_creation, NEW.redige_par);
END;

-- 13.7 Devis refusé : motif obligatoire
CREATE TRIGGER IF NOT EXISTS trg_hist_devis_motif_refus
BEFORE INSERT ON historique_devis
WHEN NEW.statut = 'refuse' AND (NEW.motif IS NULL OR length(trim(NEW.motif)) = 0)
BEGIN
    SELECT RAISE(ABORT, 'Un motif est obligatoire pour refuser un devis');
END;

-- 13.8 Historique devis -> statut courant du devis
CREATE TRIGGER IF NOT EXISTS trg_hist_devis_sync
AFTER INSERT ON historique_devis
BEGIN
    UPDATE devis
       SET statut   = NEW.statut,
           date_maj = NEW.date_changement
     WHERE id = NEW.devis_id;
END;

-- 13.9 Devis : si le prestataire a un compte, le devis doit être rédigé
--      par ce compte (sinon laissé au consultant responsable).
CREATE TRIGGER IF NOT EXISTS trg_devis_redacteur
BEFORE INSERT ON devis
WHEN EXISTS (
    SELECT 1 FROM prestataire p
     WHERE p.id = NEW.prestataire_id
       AND p.compte_id IS NOT NULL
       AND p.compte_id <> NEW.redige_par
)
BEGIN
    SELECT RAISE(ABORT, 'Le devis doit être rédigé par le compte du prestataire');
END;

-- ---------------------------------------------------------------------
-- 14. Vues publiques (jamais de contact, mot de passe, notes internes)
-- ---------------------------------------------------------------------

CREATE VIEW IF NOT EXISTS v_probleme_public AS
SELECT p.id,
       p.commune_id,
       p.titre,
       p.type_probleme_code,
       tp.libelle   AS type_libelle,
       p.latitude,
       p.longitude,
       p.statut_code,
       sp.libelle   AS statut_libelle,
       p.date_creation,
       p.date_maj,
       (SELECT COUNT(*) FROM signalement s
         WHERE s.probleme_id = p.id AND s.visibilite = 'publie') AS nb_signalements
  FROM probleme p
  JOIN type_probleme   tp ON tp.code = p.type_probleme_code
  JOIN statut_probleme sp ON sp.code = p.statut_code
 WHERE EXISTS (SELECT 1 FROM signalement s
                WHERE s.probleme_id = p.id AND s.visibilite = 'publie');

CREATE VIEW IF NOT EXISTS v_signalement_public AS
SELECT s.id,
       s.probleme_id,
       s.type_probleme_code,
       s.description,
       s.latitude,
       s.longitude,
       s.date_creation,
       c.nom AS auteur_nom
  FROM signalement s
  JOIN compte c ON c.id = s.auteur_id
 WHERE s.visibilite = 'publie';

CREATE VIEW IF NOT EXISTS v_historique_public AS
SELECT h.probleme_id,
       h.statut_code,
       sp.libelle AS statut_libelle,
       h.date_changement
  FROM historique_statut_probleme h
  JOIN statut_probleme sp ON sp.code = h.statut_code
 WHERE h.probleme_id IN (SELECT id FROM v_probleme_public);

CREATE VIEW IF NOT EXISTS v_consequence_publique AS
SELECT c.id,
       c.probleme_id,
       c.type_consequence_code,
       tc.libelle AS type_libelle,
       c.description,
       c.date_debut,
       c.date_fin_prevue,
       c.date_fin_reelle,
       (SELECT group_concat(q.nom, ', ')
          FROM consequence_quartier cq
          JOIN quartier q ON q.id = cq.quartier_id
         WHERE cq.consequence_id = c.id) AS quartiers
  FROM consequence c
  JOIN type_consequence tc ON tc.code = c.type_consequence_code
 WHERE c.publique = 1
   AND c.probleme_id IN (SELECT id FROM v_probleme_public);

CREATE VIEW IF NOT EXISTS v_probleme_stats AS
SELECT p.id AS probleme_id,
       p.commune_id,
       COUNT(s.id)             AS nb_signalements,
       MAX(COUNT(s.id) - 1, 0) AS nb_regroupes
  FROM probleme p
  LEFT JOIN signalement s ON s.probleme_id = p.id
 GROUP BY p.id;

-- ---------------------------------------------------------------------
-- 15. Données de référence
-- ---------------------------------------------------------------------
INSERT OR IGNORE INTO type_probleme (code, libelle) VALUES
    ('eau',         'Eau / coupure d''eau'),
    ('electricite', 'Électricité / coupure de courant'),
    ('route',       'Route endommagée ou barrée'),
    ('transport',   'Transports'),
    ('autre',       'Autre problème communal');

INSERT OR IGNORE INTO statut_probleme (code, libelle, ordre, est_final) VALUES
    ('signale',       'Signalé',        1, 0),
    ('en_evaluation', 'En évaluation',  2, 0),
    ('en_traitement', 'En traitement',  3, 0),
    ('bloque',        'Bloqué',         4, 0),
    ('traite',        'Traité',         5, 1);

INSERT OR IGNORE INTO type_consequence (code, libelle) VALUES
    ('route_barree',          'Route barrée'),
    ('coupure_eau',           'Coupure d''eau'),
    ('coupure_electricite',   'Coupure d''électricité'),
    ('perturbation_transport','Perturbation des transports'),
    ('autre',                 'Autre perturbation');

INSERT OR IGNORE INTO specialite (code, libelle) VALUES
    ('plomberie',    'Plomberie'),
    ('maconnerie',   'Maçonnerie'),
    ('electricite',  'Électricité'),
    ('voirie',       'Voirie'),
    ('signalisation','Signalisation / transport'),
    ('autre',        'Autre');