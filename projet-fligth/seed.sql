-- Demo data for My Memories (Manager space).
--
-- This file is intentionally non-destructive and idempotent:
--   * it never deletes or truncates existing rows;
--   * it relies on unique constraints / NOT EXISTS guards.
--
-- Apply it only after all migrations have been applied, for example:
--   sqlite3 app/database/database.sqlite < seed.sql
--
-- Do not run it automatically from the application.

PRAGMA foreign_keys = ON;

-- Product categories -------------------------------------------------------
INSERT OR IGNORE INTO categorie_produit (nom, description)
VALUES ('Albums photo', 'Albums reliés pour conserver les souvenirs imprimés.');

INSERT OR IGNORE INTO categorie_produit (nom, description)
VALUES ('Cadres et décoration', 'Cadres, tableaux et objets de décoration.');

-- Clients ------------------------------------------------------------------
INSERT OR IGNORE INTO client (nom, prenom, email, telephone, adresse, ville, notes)
VALUES (
    'Rakoto',
    'Aina',
    'aina.rakoto@example.com',
    '+261 34 00 000 01',
    'Lot II M 12 bis, Antananarivo 101',
    'Antananarivo',
    'Cliente de démonstration.'
);

INSERT OR IGNORE INTO client (nom, prenom, email, telephone, adresse, ville, notes)
VALUES (
    'Randria',
    'Tiana',
    'tiana.randria@example.com',
    '+261 33 00 000 02',
    'Rue des Roses, Toamasina 501',
    'Toamasina',
    'Client de démonstration.'
);

-- Products ----------------------------------------------------------------
INSERT INTO produit (
    nom,
    description,
    categorie_produit_id,
    prix_ariary,
    stock,
    disponible,
    actif
)
SELECT
    'Album photo cuir',
    'Album relié en cuir, 30 pages, idéal pour les photos de famille.',
    c.id,
    85000,
    12,
    1,
    1
FROM categorie_produit c
WHERE c.nom = 'Albums photo'
  AND NOT EXISTS (
      SELECT 1 FROM produit p WHERE p.nom = 'Album photo cuir' AND p.deleted_at IS NULL
  );

INSERT INTO produit (
    nom,
    description,
    categorie_produit_id,
    prix_ariary,
    stock,
    disponible,
    actif
)
SELECT
    'Cadre en bois naturel',
    'Cadre en bois 20 × 30 cm avec passe-partout blanc.',
    c.id,
    45000,
    4,
    1,
    1
FROM categorie_produit c
WHERE c.nom = 'Cadres et décoration'
  AND NOT EXISTS (
      SELECT 1 FROM produit p
      WHERE p.nom = 'Cadre en bois naturel' AND p.deleted_at IS NULL
  );

INSERT INTO produit (
    nom,
    description,
    categorie_produit_id,
    prix_ariary,
    stock,
    disponible,
    actif
)
SELECT
    'Album mini voyage',
    'Petit album souple 15 pages pour les souvenirs de voyage.',
    c.id,
    32000,
    0,
    1,
    1
FROM categorie_produit c
WHERE c.nom = 'Albums photo'
  AND NOT EXISTS (
      SELECT 1 FROM produit p
      WHERE p.nom = 'Album mini voyage' AND p.deleted_at IS NULL
  );

-- Initial price history for seeded products ------------------------------
INSERT INTO produit_prix_historique (
    produit_id,
    ancien_prix_ariary,
    nouveau_prix_ariary,
    commentaire
)
SELECT p.id, NULL, p.prix_ariary, 'Prix initial (données de démonstration)'
FROM produit p
WHERE p.nom IN (
    'Album photo cuir',
    'Cadre en bois naturel',
    'Album mini voyage'
)
  AND NOT EXISTS (
      SELECT 1 FROM produit_prix_historique h WHERE h.produit_id = p.id
  );

-- Initial stock movements for seeded products -----------------------------
INSERT INTO stock_mouvement (
    produit_id,
    type,
    quantite,
    stock_avant,
    stock_apres,
    motif
)
SELECT p.id, 'entree', p.stock, 0, p.stock, 'Stock initial (données de démonstration)'
FROM produit p
WHERE p.nom IN (
    'Album photo cuir',
    'Cadre en bois naturel',
    'Album mini voyage'
)
  AND p.stock > 0
  AND NOT EXISTS (
      SELECT 1 FROM stock_mouvement m WHERE m.produit_id = p.id
  );
