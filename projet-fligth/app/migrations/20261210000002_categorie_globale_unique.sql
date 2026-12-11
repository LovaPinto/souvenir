PRAGMA foreign_keys = OFF;

BEGIN TRANSACTION;

CREATE TABLE categorie_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL COLLATE NOCASE UNIQUE,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO categorie_new (id, nom, date_creation)
SELECT MIN(id), nom, MIN(date_creation)
FROM categorie
GROUP BY nom COLLATE NOCASE;

UPDATE souvenir
SET categorie_id = (
    SELECT n.id
    FROM categorie_new n
    JOIN categorie o ON o.id = souvenir.categorie_id
    WHERE n.nom = o.nom COLLATE NOCASE
)
WHERE categorie_id NOT IN (SELECT id FROM categorie_new);

CREATE TABLE souvenir_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL,
    description TEXT NOT NULL,
    lieu TEXT,
    date_souvenir TEXT NOT NULL,
    categorie_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,
    favori INTEGER NOT NULL DEFAULT 0 CHECK (favori IN (0, 1)),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT,
    deleted_at TEXT,
    UNIQUE (id, utilisateur_id),
    FOREIGN KEY (categorie_id) REFERENCES categorie(id) ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE RESTRICT
);

INSERT INTO souvenir_new (
    id, titre, description, lieu, date_souvenir, categorie_id,
    utilisateur_id, favori, date_creation, date_modification, deleted_at
)
SELECT id, titre, description, lieu, date_souvenir, categorie_id,
       utilisateur_id, favori, date_creation, date_modification, deleted_at
FROM souvenir;

DROP TABLE souvenir;

DROP TABLE categorie;

ALTER TABLE categorie_new RENAME TO categorie;

ALTER TABLE souvenir_new RENAME TO souvenir;

CREATE INDEX IF NOT EXISTS idx_souvenir_utilisateur ON souvenir(utilisateur_id);

CREATE INDEX IF NOT EXISTS idx_souvenir_categorie ON souvenir(categorie_id);

CREATE INDEX IF NOT EXISTS idx_souvenir_date ON souvenir(date_souvenir);

COMMIT;

PRAGMA foreign_keys = ON;
