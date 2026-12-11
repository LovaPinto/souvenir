ALTER TABLE produit
ADD COLUMN actif INTEGER NOT NULL DEFAULT 1;

ALTER TABLE produit
ADD COLUMN deleted_at TEXT;

CREATE INDEX IF NOT EXISTS idx_produit_deleted_at
    ON produit(deleted_at);

CREATE INDEX IF NOT EXISTS idx_produit_actif
    ON produit(actif);

CREATE INDEX IF NOT EXISTS idx_produit_stock
    ON produit(stock);
