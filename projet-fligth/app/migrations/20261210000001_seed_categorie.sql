-- Seed des catégories de démonstration (SQLite).
-- Les catégories sont globales et uniques : INSERT OR IGNORE s'appuie sur UNIQUE(nom).

INSERT OR IGNORE INTO categorie (nom) VALUES
    ('Famille'),
    ('Voyage'),
    ('Amis'),
    ('Travail'),
    ('Études'),
    ('Loisirs');
