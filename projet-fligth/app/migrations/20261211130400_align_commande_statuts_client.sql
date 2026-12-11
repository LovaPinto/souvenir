-- Defer foreign-key checks so the parent table can be rebuilt atomically.
PRAGMA defer_foreign_keys = ON;

-- Older orders belonged to an application user. Preserve them as clients.
INSERT OR IGNORE INTO client (nom, prenom, email, adresse)
SELECT u.nom, u.prenom, u.email, 'Adresse à compléter'
FROM utilisateur u
WHERE EXISTS (
        SELECT 1 FROM commande c WHERE c.utilisateur_id = u.id
    )
    AND NOT EXISTS (
        SELECT 1
        FROM client cl
        WHERE cl.email = u.email
          AND cl.deleted_at IS NULL
    );

CREATE TABLE commande_nouvelle (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE,
    client_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,
    date_commande TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT,
    montant_total INTEGER NOT NULL DEFAULT 0,
    statut TEXT NOT NULL DEFAULT 'draft',
    adresse_livraison TEXT NOT NULL,

    CHECK (length(trim(reference)) > 0),
    CHECK (typeof(montant_total) = 'integer' AND montant_total >= 0),
    CHECK (statut IN ('draft', 'validated', 'delivered', 'cancelled')),
    CHECK (length(trim(adresse_livraison)) > 0),
    UNIQUE (id, utilisateur_id),

    FOREIGN KEY (client_id)
        REFERENCES client(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE RESTRICT
);

INSERT INTO commande_nouvelle (
    id,
    reference,
    client_id,
    utilisateur_id,
    date_commande,
    montant_total,
    statut,
    adresse_livraison
)
SELECT
    c.id,
    c.reference,
    (
        SELECT cl.id
        FROM client cl
        WHERE cl.email = u.email
          AND cl.deleted_at IS NULL
        LIMIT 1
    ),
    c.utilisateur_id,
    c.date_commande,
    c.montant_total,
    CASE c.statut
        WHEN 'confirmee' THEN 'validated'
        WHEN 'en_preparation' THEN 'validated'
        WHEN 'expediee' THEN 'validated'
        WHEN 'livree' THEN 'delivered'
        WHEN 'annulee' THEN 'cancelled'
        ELSE 'draft'
    END,
    c.adresse_livraison
FROM commande c
LEFT JOIN utilisateur u ON u.id = c.utilisateur_id;

DROP TABLE commande;

ALTER TABLE commande_nouvelle RENAME TO commande;

CREATE INDEX IF NOT EXISTS idx_commande_client_date
    ON commande(client_id, date_commande);

CREATE INDEX IF NOT EXISTS idx_commande_utilisateur_date
    ON commande(utilisateur_id, date_commande);

CREATE INDEX IF NOT EXISTS idx_commande_statut_date
    ON commande(statut, date_commande);

CREATE TABLE historique_commande_nouvelle (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    statut_precedent TEXT,
    statut_nouveau TEXT NOT NULL,
    utilisateur_id INTEGER,
    date_changement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    commentaire TEXT,

    CHECK (statut_precedent IS NULL OR statut_precedent IN (
        'draft', 'validated', 'delivered', 'cancelled'
    )),
    CHECK (statut_nouveau IN (
        'draft', 'validated', 'delivered', 'cancelled'
    )),
    CHECK (statut_precedent IS NULL OR statut_precedent <> statut_nouveau),

    FOREIGN KEY (commande_id)
        REFERENCES commande(id)
        ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE SET NULL
);

INSERT INTO historique_commande_nouvelle (
    id,
    commande_id,
    statut_precedent,
    statut_nouveau,
    utilisateur_id,
    date_changement,
    commentaire
)
SELECT
    h.id,
    h.commande_id,
    CASE h.statut_precedent
        WHEN 'confirmee' THEN 'validated'
        WHEN 'en_preparation' THEN 'validated'
        WHEN 'expediee' THEN 'validated'
        WHEN 'livree' THEN 'delivered'
        WHEN 'annulee' THEN 'cancelled'
        WHEN 'en_attente' THEN 'draft'
        ELSE NULL
    END,
    CASE h.statut_nouveau
        WHEN 'confirmee' THEN 'validated'
        WHEN 'en_preparation' THEN 'validated'
        WHEN 'expediee' THEN 'validated'
        WHEN 'livree' THEN 'delivered'
        WHEN 'annulee' THEN 'cancelled'
        WHEN 'en_attente' THEN 'draft'
        ELSE 'draft'
    END,
    h.utilisateur_id,
    h.date_changement,
    h.commentaire
FROM historique_commande h
WHERE NOT (
    CASE h.statut_precedent
        WHEN 'confirmee' THEN 'validated'
        WHEN 'en_preparation' THEN 'validated'
        WHEN 'expediee' THEN 'validated'
        WHEN 'livree' THEN 'delivered'
        WHEN 'annulee' THEN 'cancelled'
        WHEN 'en_attente' THEN 'draft'
        ELSE NULL
    END
    IS NOT NULL
    AND CASE h.statut_precedent
        WHEN 'confirmee' THEN 'validated'
        WHEN 'en_preparation' THEN 'validated'
        WHEN 'expediee' THEN 'validated'
        WHEN 'livree' THEN 'delivered'
        WHEN 'annulee' THEN 'cancelled'
        WHEN 'en_attente' THEN 'draft'
        ELSE NULL
    END = CASE h.statut_nouveau
        WHEN 'confirmee' THEN 'validated'
        WHEN 'en_preparation' THEN 'validated'
        WHEN 'expediee' THEN 'validated'
        WHEN 'livree' THEN 'delivered'
        WHEN 'annulee' THEN 'cancelled'
        WHEN 'en_attente' THEN 'draft'
        ELSE 'draft'
    END
);

INSERT INTO historique_commande_nouvelle (
    commande_id,
    statut_precedent,
    statut_nouveau,
    utilisateur_id,
    date_changement,
    commentaire
)
SELECT
    h.commande_id,
    NULL,
    CASE h.statut_nouveau
        WHEN 'confirmee' THEN 'validated'
        WHEN 'en_preparation' THEN 'validated'
        WHEN 'expediee' THEN 'validated'
        WHEN 'livree' THEN 'delivered'
        WHEN 'annulee' THEN 'cancelled'
        WHEN 'en_attente' THEN 'draft'
        ELSE 'draft'
    END,
    h.utilisateur_id,
    h.date_changement,
    h.commentaire
FROM historique_commande h
WHERE CASE h.statut_precedent
        WHEN 'confirmee' THEN 'validated'
        WHEN 'en_preparation' THEN 'validated'
        WHEN 'expediee' THEN 'validated'
        WHEN 'livree' THEN 'delivered'
        WHEN 'annulee' THEN 'cancelled'
        WHEN 'en_attente' THEN 'draft'
        ELSE NULL
    END
    = CASE h.statut_nouveau
        WHEN 'confirmee' THEN 'validated'
        WHEN 'en_preparation' THEN 'validated'
        WHEN 'expediee' THEN 'validated'
        WHEN 'livree' THEN 'delivered'
        WHEN 'annulee' THEN 'cancelled'
        WHEN 'en_attente' THEN 'draft'
        ELSE 'draft'
    END;

DROP TABLE historique_commande;

ALTER TABLE historique_commande_nouvelle RENAME TO historique_commande;

CREATE INDEX IF NOT EXISTS idx_historique_commande_date
    ON historique_commande(commande_id, date_changement);

CREATE INDEX IF NOT EXISTS idx_historique_commande_utilisateur
    ON historique_commande(utilisateur_id);
