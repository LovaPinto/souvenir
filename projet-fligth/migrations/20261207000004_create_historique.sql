CREATE TABLE IF NOT EXISTS historique (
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