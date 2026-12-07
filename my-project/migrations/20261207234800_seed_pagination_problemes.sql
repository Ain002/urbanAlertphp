INSERT OR IGNORE INTO probleme (
    id, commune_id, type_probleme_code, titre, latitude, longitude, statut_code
) VALUES
    (
        '10000000000000000000000000000004',
        '00000000000000000000000000000001',
        'eau',
        'Fuite d''eau sur la conduite près du marché.',
        -18.9120,
        47.5253,
        'signale'
    ),
    (
        '10000000000000000000000000000005',
        '00000000000000000000000000000002',
        'route',
        'Signalisation endommagée au carrefour principal.',
        -18.1465,
        49.4012,
        'en_evaluation'
    ),
    (
        '10000000000000000000000000000006',
        '00000000000000000000000000000001',
        'electricite',
        'Éclairage public en panne dans la rue des écoles.',
        -18.8840,
        47.5120,
        'en_traitement'
    ),
    (
        '10000000000000000000000000000007',
        '00000000000000000000000000000002',
        'autre',
        'Déchets accumulés près de l''arrêt de taxi-brousse.',
        -18.1510,
        49.3985,
        'signale'
    ),
    (
        '10000000000000000000000000000008',
        '00000000000000000000000000000001',
        'transport',
        'Arrêt de bus inaccessible aux personnes à mobilité réduite.',
        -18.8970,
        47.5160,
        'traite'
    );
