CREATE TABLE IF NOT EXISTS client (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT COLLATE NOCASE,
    telephone TEXT,
    adresse TEXT NOT NULL,
    ville TEXT,
    notes TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT,
    deleted_at TEXT,

    CHECK (length(trim(nom)) > 0),
    CHECK (length(trim(prenom)) > 0),
    CHECK (length(trim(adresse)) > 0),
    CHECK (email IS NULL OR trim(email) = '' OR instr(email, '@') > 1)
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_client_email_actif
    ON client(email COLLATE NOCASE)
    WHERE deleted_at IS NULL AND email IS NOT NULL AND trim(email) <> '';

CREATE INDEX IF NOT EXISTS idx_client_deleted_at
    ON client(deleted_at);

CREATE INDEX IF NOT EXISTS idx_client_nom
    ON client(nom COLLATE NOCASE, prenom COLLATE NOCASE);
