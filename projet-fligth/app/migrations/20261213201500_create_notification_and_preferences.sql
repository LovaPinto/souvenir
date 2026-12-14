-- ============================================================
-- In-app notifications and per-user notification preference.
-- ============================================================

-- One notification per user event. The technical order status stays
-- unchanged (draft/validated/delivered/cancelled); only the message
-- and the read flag are stored here.
CREATE TABLE IF NOT EXISTS notification (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    commande_id INTEGER,
    type TEXT NOT NULL,
    message TEXT NOT NULL,
    lue INTEGER NOT NULL DEFAULT 0,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_lecture TEXT,

    CHECK (lue IN (0, 1)),
    CHECK (type IN (
        'commande_confirmation',
        'commande_validation',
        'commande_livraison',
        'commande_annulation'
    )),

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE CASCADE,
    FOREIGN KEY (commande_id)
        REFERENCES commande(id)
        ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_notification_utilisateur_lue_date
    ON notification(utilisateur_id, lue, date_creation);

CREATE INDEX IF NOT EXISTS idx_notification_commande
    ON notification(commande_id);

-- In-app notifications can be disabled independently from e-mail alerts.
ALTER TABLE utilisateur
    ADD COLUMN notifications_app INTEGER NOT NULL DEFAULT 1;
