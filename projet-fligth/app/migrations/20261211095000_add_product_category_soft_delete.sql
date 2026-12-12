ALTER TABLE categorie_produit
ADD COLUMN deleted_at TEXT;

CREATE INDEX IF NOT EXISTS idx_categorie_produit_deleted_at
ON categorie_produit(deleted_at);
