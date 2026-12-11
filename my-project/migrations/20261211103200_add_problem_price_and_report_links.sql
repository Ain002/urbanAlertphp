ALTER TABLE type_probleme
    ADD COLUMN pu_mga NUMERIC CHECK (pu_mga IS NULL OR pu_mga >= 0);

CREATE TABLE signalement_probleme (
    signalement_id TEXT NOT NULL REFERENCES signalement (id) ON DELETE CASCADE,
    probleme_id TEXT NOT NULL REFERENCES probleme (id) ON DELETE RESTRICT,
    PRIMARY KEY (signalement_id, probleme_id)
);

INSERT INTO signalement_probleme (signalement_id, probleme_id)
SELECT id, probleme_id FROM signalement;

CREATE INDEX idx_signalement_probleme_probleme
    ON signalement_probleme (probleme_id);

DROP VIEW IF EXISTS v_probleme_public;
CREATE VIEW v_probleme_public AS
SELECT p.id,
       p.commune_id,
       p.titre,
       p.type_probleme_code,
       tp.libelle AS type_libelle,
       p.latitude,
       p.longitude,
       p.statut_code,
       sp.libelle AS statut_libelle,
       p.date_creation,
       p.date_maj,
       (SELECT COUNT(*) FROM signalement s
         JOIN signalement_probleme x ON x.signalement_id = s.id
         WHERE x.probleme_id = p.id AND s.visibilite = 'publie') AS nb_signalements
  FROM probleme p
  JOIN type_probleme tp ON tp.code = p.type_probleme_code
  JOIN statut_probleme sp ON sp.code = p.statut_code
 WHERE EXISTS (
       SELECT 1 FROM signalement s
        JOIN signalement_probleme x ON x.signalement_id = s.id
        WHERE x.probleme_id = p.id AND s.visibilite = 'publie'
 );

DROP VIEW IF EXISTS v_signalement_public;
CREATE VIEW v_signalement_public AS
SELECT s.id,
       x.probleme_id,
       p.type_probleme_code,
       s.description,
       s.latitude,
       s.longitude,
       s.date_creation,
       c.nom AS auteur_nom
  FROM signalement s
  JOIN signalement_probleme x ON x.signalement_id = s.id
  JOIN probleme p ON p.id = x.probleme_id
  JOIN compte c ON c.id = s.auteur_id
 WHERE s.visibilite = 'publie';

DROP VIEW IF EXISTS v_probleme_stats;
CREATE VIEW v_probleme_stats AS
SELECT p.id AS probleme_id,
       p.commune_id,
       COUNT(x.signalement_id) AS nb_signalements,
       MAX(COUNT(x.signalement_id) - 1, 0) AS nb_regroupes
  FROM probleme p
  LEFT JOIN signalement_probleme x ON x.probleme_id = p.id
 GROUP BY p.id;

DROP TRIGGER IF EXISTS trg_hist_probleme_notifier;
CREATE TRIGGER trg_hist_probleme_notifier
AFTER INSERT ON historique_statut_probleme
BEGIN
    INSERT INTO notification (compte_id, probleme_id, type, message)
    SELECT DISTINCT s.auteur_id, NEW.probleme_id, 'changement_statut',
           'Le statut de votre signalement est maintenant : ' ||
           (SELECT libelle FROM statut_probleme WHERE code = NEW.statut_code)
      FROM signalement s
      JOIN signalement_probleme x ON x.signalement_id = s.id
     WHERE x.probleme_id = NEW.probleme_id
        AND s.visibilite <> 'masque'; END;
