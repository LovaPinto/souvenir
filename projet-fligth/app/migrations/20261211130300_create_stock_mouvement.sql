CREATE TABLE IF NOT EXISTS stock_mouvement (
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

CREATE INDEX IF NOT EXISTS idx_stock_mouvement_produit_date
    ON stock_mouvement(produit_id, date_mouvement);

CREATE INDEX IF NOT EXISTS idx_stock_mouvement_commande
    ON stock_mouvement(commande_id);

CREATE INDEX IF NOT EXISTS idx_stock_mouvement_date
    ON stock_mouvement(date_mouvement);
