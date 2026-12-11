-- Complete SQLite schema for My Memories (Manager space).
-- Generated from app/migrations in chronological order.
-- Do not edit existing migrations; apply them with migrate.php or php runway migrate.

PRAGMA foreign_keys = ON;

CREATE TABLE utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
, role_id INTEGER REFERENCES role(id));
CREATE TABLE login_tentatives (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    adresse_ip TEXT,
    date_tentative DATETIME DEFAULT CURRENT_TIMESTAMP,
    succes INTEGER DEFAULT 0
);
CREATE INDEX idx_login_tentatives_email
ON login_tentatives(email);
CREATE INDEX idx_login_tentatives_date
ON login_tentatives(date_tentative);
CREATE TABLE role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    description TEXT
);
CREATE TABLE categorie (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL COLLATE NOCASE,
    utilisateur_id INTEGER NOT NULL,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE (nom, utilisateur_id),
    UNIQUE (id, utilisateur_id),

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE RESTRICT
);
CREATE TABLE souvenir (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL,
    description TEXT NOT NULL,
    lieu TEXT,
    date_souvenir TEXT NOT NULL,
    categorie_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,

    favori INTEGER NOT NULL DEFAULT 0
        CHECK (favori IN (0, 1)),

    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT,
    deleted_at TEXT,

    UNIQUE (id, utilisateur_id),

    FOREIGN KEY (categorie_id, utilisateur_id)
        REFERENCES categorie(id, utilisateur_id)
        ON DELETE RESTRICT,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE RESTRICT
);
CREATE INDEX idx_souvenir_utilisateur
ON souvenir(utilisateur_id);
CREATE INDEX idx_souvenir_categorie
ON souvenir(categorie_id);
CREATE INDEX idx_souvenir_date
ON souvenir(date_souvenir);
CREATE TABLE historique (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    souvenir_id INTEGER,
    utilisateur_id INTEGER NOT NULL,
    action TEXT NOT NULL,

    date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (souvenir_id)
        REFERENCES souvenir(id)
        ON DELETE SET NULL,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE RESTRICT
);
CREATE TABLE categorie_produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL COLLATE NOCASE,
    description TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT,

    CHECK (length(trim(nom)) > 0),
    UNIQUE (nom)
);
CREATE TABLE produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT NOT NULL,
    categorie_produit_id INTEGER NOT NULL,
    prix_ariary INTEGER NOT NULL,
    stock INTEGER NOT NULL DEFAULT 0,
    image TEXT,
    disponible INTEGER NOT NULL DEFAULT 1,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT, actif INTEGER NOT NULL DEFAULT 1, deleted_at TEXT,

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
CREATE TABLE commande_detail (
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
CREATE TABLE commande_souvenir (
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
CREATE INDEX idx_produit_categorie
    ON produit(categorie_produit_id);
CREATE INDEX idx_produit_prix
    ON produit(prix_ariary);
CREATE INDEX idx_produit_disponible
    ON produit(disponible);
CREATE INDEX idx_commande_detail_commande_utilisateur
    ON commande_detail(commande_id, utilisateur_id);
CREATE INDEX idx_commande_detail_produit
    ON commande_detail(produit_id);
CREATE INDEX idx_commande_souvenir_detail
    ON commande_souvenir(commande_detail_id, commande_id, utilisateur_id);
CREATE INDEX idx_commande_souvenir_souvenir
    ON commande_souvenir(souvenir_id, utilisateur_id);
CREATE INDEX idx_categorie_produit_deleted_at
ON categorie_produit(deleted_at);
CREATE TABLE client (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT COLLATE NOCASE,
    telephone TEXT,
    adresse TEXT NOT NULL,
    ville TEXT,
    notes TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT,
    deleted_at TEXT,

    CHECK (length(trim(nom)) > 0),
    CHECK (length(trim(prenom)) > 0),
    CHECK (length(trim(adresse)) > 0),
    CHECK (email IS NULL OR trim(email) = '' OR instr(email, '@') > 1)
);
CREATE UNIQUE INDEX idx_client_email_actif
    ON client(email COLLATE NOCASE)
    WHERE deleted_at IS NULL AND email IS NOT NULL AND trim(email) <> '';
CREATE INDEX idx_client_deleted_at
    ON client(deleted_at);
CREATE INDEX idx_client_nom
    ON client(nom COLLATE NOCASE, prenom COLLATE NOCASE);
CREATE INDEX idx_produit_deleted_at
    ON produit(deleted_at);
CREATE INDEX idx_produit_actif
    ON produit(actif);
CREATE INDEX idx_produit_stock
    ON produit(stock);
CREATE TABLE produit_prix_historique (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id INTEGER NOT NULL,
    ancien_prix_ariary INTEGER,
    nouveau_prix_ariary INTEGER NOT NULL,
    utilisateur_id INTEGER,
    date_changement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    commentaire TEXT,

    CHECK (ancien_prix_ariary IS NULL OR ancien_prix_ariary > 0),
    CHECK (nouveau_prix_ariary > 0),

    FOREIGN KEY (produit_id)
        REFERENCES produit(id)
        ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE SET NULL
);
CREATE INDEX idx_prix_historique_produit_date
    ON produit_prix_historique(produit_id, date_changement);
CREATE INDEX idx_prix_historique_date
    ON produit_prix_historique(date_changement);
CREATE TABLE stock_mouvement (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id INTEGER NOT NULL,
    type TEXT NOT NULL,
    quantite INTEGER NOT NULL,
    stock_avant INTEGER NOT NULL,
    stock_apres INTEGER NOT NULL,
    motif TEXT,
    commande_id INTEGER,
    utilisateur_id INTEGER,
    date_mouvement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CHECK (type IN ('entree', 'sortie')),
    CHECK (quantite > 0),
    CHECK (stock_avant >= 0),
    CHECK (stock_apres >= 0),

    FOREIGN KEY (produit_id)
        REFERENCES produit(id)
        ON DELETE RESTRICT,
    FOREIGN KEY (commande_id)
        REFERENCES commande(id)
        ON DELETE SET NULL,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE SET NULL
);
CREATE INDEX idx_stock_mouvement_produit_date
    ON stock_mouvement(produit_id, date_mouvement);
CREATE INDEX idx_stock_mouvement_commande
    ON stock_mouvement(commande_id);
CREATE INDEX idx_stock_mouvement_date
    ON stock_mouvement(date_mouvement);
CREATE TABLE IF NOT EXISTS "commande" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE,
    client_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,
    date_commande TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT,
    montant_total INTEGER NOT NULL DEFAULT 0,
    statut TEXT NOT NULL DEFAULT 'draft',
    adresse_livraison TEXT NOT NULL,

    CHECK (length(trim(reference)) > 0),
    CHECK (typeof(montant_total) = 'integer' AND montant_total >= 0),
    CHECK (statut IN ('draft', 'validated', 'delivered', 'cancelled')),
    CHECK (length(trim(adresse_livraison)) > 0),
    UNIQUE (id, utilisateur_id),

    FOREIGN KEY (client_id)
        REFERENCES client(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE RESTRICT
);
CREATE INDEX idx_commande_client_date
    ON commande(client_id, date_commande);
CREATE INDEX idx_commande_utilisateur_date
    ON commande(utilisateur_id, date_commande);
CREATE INDEX idx_commande_statut_date
    ON commande(statut, date_commande);
CREATE TABLE IF NOT EXISTS "historique_commande" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    statut_precedent TEXT,
    statut_nouveau TEXT NOT NULL,
    utilisateur_id INTEGER,
    date_changement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    commentaire TEXT,

    CHECK (statut_precedent IS NULL OR statut_precedent IN (
        'draft', 'validated', 'delivered', 'cancelled'
    )),
    CHECK (statut_nouveau IN (
        'draft', 'validated', 'delivered', 'cancelled'
    )),
    CHECK (statut_precedent IS NULL OR statut_precedent <> statut_nouveau),

    FOREIGN KEY (commande_id)
        REFERENCES commande(id)
        ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE SET NULL
);
CREATE INDEX idx_historique_commande_date
    ON historique_commande(commande_id, date_changement);
CREATE INDEX idx_historique_commande_utilisateur
    ON historique_commande(utilisateur_id);
