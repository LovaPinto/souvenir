CREATE TABLE IF NOT EXISTS souvenir (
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

CREATE INDEX IF NOT EXISTS idx_souvenir_utilisateur
ON souvenir(utilisateur_id);

CREATE INDEX IF NOT EXISTS idx_souvenir_categorie
ON souvenir(categorie_id);

CREATE INDEX IF NOT EXISTS idx_souvenir_date
ON souvenir(date_souvenir);