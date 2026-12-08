CREATE TABLE IF NOT EXISTS roles (
    id      VARCHAR(32)  NOT NULL PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL UNIQUE
);

INSERT INTO roles (id, libelle) VALUES
    ('citoyen', 'Citoyen'),
    ('consultant', 'Consultant'),
    ('gestionnaire', 'Gestionnaire'),
    ('administrateur', 'Administrateur'),
    ('prestataire', 'Prestataire')
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

ALTER TABLE compte
    MODIFY `role` VARCHAR(32) NOT NULL,
    ADD CONSTRAINT fk_compte_role FOREIGN KEY (`role`)
        REFERENCES roles (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT;
