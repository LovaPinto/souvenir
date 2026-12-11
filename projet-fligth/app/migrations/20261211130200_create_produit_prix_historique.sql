CREATE TABLE IF NOT EXISTS produit_prix_historique (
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

CREATE INDEX IF NOT EXISTS idx_prix_historique_produit_date
    ON produit_prix_historique(produit_id, date_changement);

CREATE INDEX IF NOT EXISTS idx_prix_historique_date
    ON produit_prix_historique(date_changement);
