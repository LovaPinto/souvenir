INSERT OR IGNORE INTO categorie_produit (nom, description)
VALUES
    ('Albums photo', 'Albums pour conserver les souvenirs en images.'),
    ('Cadres photo', 'Cadres décoratifs pour photos et souvenirs.'),
    ('Cadeaux personnalisés', 'Objets personnalisés à offrir.');

INSERT INTO produit (
    nom,
    description,
    categorie_produit_id,
    prix_ariary,
    stock,
    image,
    disponible,
    actif
)
SELECT
    'Album photo classique',
    'Album photo élégant pour les souvenirs du quotidien.',
    c.id,
    85000,
    12,
    NULL,
    1,
    1
FROM categorie_produit c
WHERE c.nom = 'Albums photo'
  AND NOT EXISTS (
      SELECT 1 FROM produit p WHERE p.nom = 'Album photo classique'
  );

INSERT INTO produit (
    nom,
    description,
    categorie_produit_id,
    prix_ariary,
    stock,
    image,
    disponible,
    actif
)
SELECT
    'Album photo premium',
    'Album photo grand format avec couverture rigide.',
    c.id,
    125000,
    7,
    NULL,
    1,
    1
FROM categorie_produit c
WHERE c.nom = 'Albums photo'
  AND NOT EXISTS (
      SELECT 1 FROM produit p WHERE p.nom = 'Album photo premium'
  );

INSERT INTO produit (
    nom,
    description,
    categorie_produit_id,
    prix_ariary,
    stock,
    image,
    disponible,
    actif
)
SELECT
    'Cadre photo en bois',
    'Cadre en bois naturel pour afficher une photo.',
    c.id,
    55000,
    10,
    NULL,
    1,
    1
FROM categorie_produit c
WHERE c.nom = 'Cadres photo'
  AND NOT EXISTS (
      SELECT 1 FROM produit p WHERE p.nom = 'Cadre photo en bois'
  );

INSERT INTO produit (
    nom,
    description,
    categorie_produit_id,
    prix_ariary,
    stock,
    image,
    disponible,
    actif
)
SELECT
    'Boîte à souvenirs',
    'Boîte décorative pour conserver lettres et petits objets.',
    c.id,
    35000,
    15,
    NULL,
    1,
    1
FROM categorie_produit c
WHERE c.nom = 'Cadeaux personnalisés'
  AND NOT EXISTS (
      SELECT 1 FROM produit p WHERE p.nom = 'Boîte à souvenirs'
  );

INSERT INTO produit (
    nom,
    description,
    categorie_produit_id,
    prix_ariary,
    stock,
    image,
    disponible,
    actif
)
SELECT
    'Mug photo personnalisé',
    'Mug personnalisable avec une photo ou un souvenir.',
    c.id,
    30000,
    20,
    NULL,
    1,
    1
FROM categorie_produit c
WHERE c.nom = 'Cadeaux personnalisés'
  AND NOT EXISTS (
      SELECT 1 FROM produit p WHERE p.nom = 'Mug photo personnalisé'
  );

INSERT INTO produit_prix_historique (
    produit_id,
    ancien_prix_ariary,
    nouveau_prix_ariary,
    utilisateur_id,
    commentaire
)
SELECT
    p.id,
    NULL,
    CASE WHEN p.nom = 'Album photo premium' THEN 115000 ELSE p.prix_ariary END,
    (
        SELECT u.id
        FROM utilisateur u
        INNER JOIN role r ON r.id = u.role_id
        WHERE r.nom = 'GESTIONNAIRE'
        ORDER BY u.id
        LIMIT 1
    ),
    'Donnée de démonstration - prix initial'
FROM produit p
WHERE p.nom IN (
    'Album photo classique',
    'Album photo premium',
    'Cadre photo en bois',
    'Boîte à souvenirs',
    'Mug photo personnalisé'
)
  AND NOT EXISTS (
      SELECT 1
      FROM produit_prix_historique h
      WHERE h.produit_id = p.id
        AND h.commentaire = 'Donnée de démonstration - prix initial'
  );

INSERT INTO produit_prix_historique (
    produit_id,
    ancien_prix_ariary,
    nouveau_prix_ariary,
    utilisateur_id,
    commentaire
)
SELECT
    p.id,
    115000,
    125000,
    (
        SELECT u.id
        FROM utilisateur u
        INNER JOIN role r ON r.id = u.role_id
        WHERE r.nom = 'GESTIONNAIRE'
        ORDER BY u.id
        LIMIT 1
    ),
    'Donnée de démonstration - ajustement de prix'
FROM produit p
WHERE p.nom = 'Album photo premium'
  AND p.prix_ariary = 125000
  AND NOT EXISTS (
      SELECT 1
      FROM produit_prix_historique h
      WHERE h.produit_id = p.id
        AND h.commentaire = 'Donnée de démonstration - ajustement de prix'
  );

INSERT INTO stock_mouvement (
    produit_id,
    type,
    quantite,
    stock_avant,
    stock_apres,
    motif,
    utilisateur_id
)
SELECT
    p.id,
    'entree',
    p.stock,
    0,
    p.stock,
    'Donnée de démonstration - stock initial',
    (
        SELECT u.id
        FROM utilisateur u
        INNER JOIN role r ON r.id = u.role_id
        WHERE r.nom = 'GESTIONNAIRE'
        ORDER BY u.id
        LIMIT 1
    )
FROM produit p
WHERE p.nom IN (
    'Album photo classique',
    'Album photo premium',
    'Cadre photo en bois',
    'Boîte à souvenirs',
    'Mug photo personnalisé'
)
  AND p.stock > 0
  AND NOT EXISTS (
      SELECT 1
      FROM stock_mouvement m
      WHERE m.produit_id = p.id
        AND m.motif = 'Donnée de démonstration - stock initial'
  );
