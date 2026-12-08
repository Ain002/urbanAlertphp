INSERT OR IGNORE INTO commune (id, nom, devise) VALUES
    ('00000000000000000000000000000001', 'Antananarivo', 'MGA'),
    ('00000000000000000000000000000002', 'Toamasina', 'MGA');

INSERT OR IGNORE INTO probleme (
    id, commune_id, type_probleme_code, titre, latitude, longitude, statut_code
) VALUES
    (
        '10000000000000000000000000000001',
        '00000000000000000000000000000001',
        'route',
        'Nid-de-poule dangereux près de l''école primaire.',
        -18.8792,
        47.5079,
        'en_traitement'
    ),
    (
        '10000000000000000000000000000002',
        '00000000000000000000000000000001',
        'eau',
        'Coupure d''eau signalée dans le quartier depuis ce matin.',
        -18.9012,
        47.5213,
        'signale'
    ),
    (
        '10000000000000000000000000000003',
        '00000000000000000000000000000002',
        'electricite',
        'Pannes répétées sur plusieurs rues du quartier.',
        -18.1496,
        49.4020,
        'en_evaluation'
    );
