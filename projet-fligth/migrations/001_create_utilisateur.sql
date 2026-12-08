
CREATE TABLE IF NOT EXISTS utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Données de test
INSERT INTO utilisateur (nom, prenom, email, mot_de_passe)
VALUES
('Rakoto', 'Jean', 'jean@gmail.com', '$2y$12$tPqTVhGwidY0yj.Xtk16e.FvprTzdoXTDqrkoXYh0y9E8FNBmuKxS'),
('Rabe', 'Marie', 'marie@gmail.com', '$2y$12$tPqTVhGwidY0yj.Xtk16e.FvprTzdoXTDqrkoXYh0y9E8FNBmuKxS');
