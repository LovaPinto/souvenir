CREATE TABLE IF NOT EXISTS role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    description TEXT
);

INSERT OR IGNORE INTO role (nom, description)
VALUES
    ('ADMIN', 'Administrateur'),
    ('USER', 'Utilisateur standard'),
    ('GESTIONNAIRE', 'Gestionnaire de contenu');