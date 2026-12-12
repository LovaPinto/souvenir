CREATE TABLE IF NOT EXISTS categorie_produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL COLLATE NOCASE,
    description TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CHECK (length(trim(nom)) > 0),
    UNIQUE (nom)
);

CREATE TABLE IF NOT EXISTS produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT NOT NULL,
    categorie_produit_id INTEGER NOT NULL,
    prix_ariary INTEGER NOT NULL,
    stock INTEGER NOT NULL DEFAULT 0,
    image TEXT,
    disponible INTEGER NOT NULL DEFAULT 1,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT,

    CHECK (length(trim(nom)) > 0),
    CHECK (length(trim(description)) > 0),
    CHECK (typeof(prix_ariary) = 'integer' AND prix_ariary > 0),
    CHECK (typeof(stock) = 'integer' AND stock >= 0),
    CHECK (disponible IN (0, 1)),
    CHECK (image IS NULL OR length(trim(image)) > 0),

    FOREIGN KEY (categorie_produit_id)
        REFERENCES categorie_produit(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE,
    utilisateur_id INTEGER NOT NULL,
    date_commande TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    montant_total INTEGER NOT NULL DEFAULT 0,
    statut TEXT NOT NULL DEFAULT 'en_attente',
    adresse_livraison TEXT NOT NULL,

    CHECK (length(trim(reference)) > 0),
    CHECK (typeof(montant_total) = 'integer' AND montant_total >= 0),
    CHECK (statut IN (
        'en_attente',
        'confirmee',
        'en_preparation',
        'expediee',
        'livree',
        'annulee'
    )),
    CHECK (length(trim(adresse_livraison)) > 0),
    UNIQUE (id, utilisateur_id),

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS commande_detail (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,
    produit_id INTEGER NOT NULL,
    quantite INTEGER NOT NULL,
    prix_unitaire_ariary INTEGER NOT NULL,

    CHECK (typeof(quantite) = 'integer' AND quantite > 0),
    CHECK (typeof(prix_unitaire_ariary) = 'integer' AND prix_unitaire_ariary > 0),
    UNIQUE (commande_id, produit_id),
    UNIQUE (id, commande_id, utilisateur_id),

    FOREIGN KEY (commande_id, utilisateur_id)
        REFERENCES commande(id, utilisateur_id)
        ON DELETE CASCADE,
    FOREIGN KEY (produit_id)
        REFERENCES produit(id)
        ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS commande_souvenir (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    commande_detail_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,
    souvenir_id INTEGER NOT NULL,
    ordre INTEGER NOT NULL DEFAULT 1,
    date_selection TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CHECK (typeof(ordre) = 'integer' AND ordre > 0),
    UNIQUE (commande_detail_id, souvenir_id),
    UNIQUE (commande_detail_id, ordre),

    FOREIGN KEY (commande_detail_id, commande_id, utilisateur_id)
        REFERENCES commande_detail(id, commande_id, utilisateur_id)
        ON DELETE CASCADE,
    FOREIGN KEY (souvenir_id, utilisateur_id)
        REFERENCES souvenir(id, utilisateur_id)
        ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS historique_commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    statut_precedent TEXT,
    statut_nouveau TEXT NOT NULL,
    utilisateur_id INTEGER,
    date_changement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    commentaire TEXT,

    CHECK (statut_precedent IS NULL OR statut_precedent IN (
        'en_attente',
        'confirmee',
        'en_preparation',
        'expediee',
        'livree',
        'annulee'
    )),
    CHECK (statut_nouveau IN (
        'en_attente',
        'confirmee',
        'en_preparation',
        'expediee',
        'livree',
        'annulee'
    )),
    CHECK (statut_precedent IS NULL OR statut_precedent <> statut_nouveau),

    FOREIGN KEY (commande_id)
        REFERENCES commande(id)
        ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_produit_categorie
    ON produit(categorie_produit_id);

CREATE INDEX IF NOT EXISTS idx_produit_prix
    ON produit(prix_ariary);

CREATE INDEX IF NOT EXISTS idx_produit_disponible
    ON produit(disponible);

CREATE INDEX IF NOT EXISTS idx_commande_utilisateur_date
    ON commande(utilisateur_id, date_commande);

CREATE INDEX IF NOT EXISTS idx_commande_statut_date
    ON commande(statut, date_commande);

CREATE INDEX IF NOT EXISTS idx_commande_detail_commande_utilisateur
    ON commande_detail(commande_id, utilisateur_id);

CREATE INDEX IF NOT EXISTS idx_commande_detail_produit
    ON commande_detail(produit_id);

CREATE INDEX IF NOT EXISTS idx_commande_souvenir_detail
    ON commande_souvenir(commande_detail_id, commande_id, utilisateur_id);

CREATE INDEX IF NOT EXISTS idx_commande_souvenir_souvenir
    ON commande_souvenir(souvenir_id, utilisateur_id);

CREATE INDEX IF NOT EXISTS idx_historique_commande_date
    ON historique_commande(commande_id, date_changement);

CREATE INDEX IF NOT EXISTS idx_historique_commande_utilisateur
    ON historique_commande(utilisateur_id);
