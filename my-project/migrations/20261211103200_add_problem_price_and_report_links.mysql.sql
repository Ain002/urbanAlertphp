ALTER TABLE type_probleme
    ADD COLUMN pu_mga DECIMAL(12,2) NULL;

CREATE TABLE signalement_probleme (
    signalement_id VARCHAR(64) NOT NULL,
    probleme_id VARCHAR(64) NOT NULL,
    PRIMARY KEY (signalement_id, probleme_id),
    INDEX idx_signalement_probleme_probleme (probleme_id),
    CONSTRAINT fk_signalement_probleme_signalement
        FOREIGN KEY (signalement_id) REFERENCES signalement (id) ON DELETE CASCADE,
    CONSTRAINT fk_signalement_probleme_probleme
        FOREIGN KEY (probleme_id) REFERENCES probleme (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO signalement_probleme (signalement_id, probleme_id)
SELECT id, probleme_id FROM signalement;
