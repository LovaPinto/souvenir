-- ============================================================
-- Link a customer record to an application user, add profile
-- fields and allow a personalisation text on order lines.
-- ============================================================

-- One active client record per application user. The column is
-- nullable so manager-created customers keep working unchanged.
ALTER TABLE client
    ADD COLUMN utilisateur_id INTEGER
        REFERENCES utilisateur(id)
        ON DELETE SET NULL;

-- Reuse an existing client created by a manager when the e-mail
-- already matches an application account.
UPDATE client
SET utilisateur_id = (
    SELECT u.id
    FROM utilisateur u
    WHERE u.email = client.email COLLATE NOCASE
    LIMIT 1
)
WHERE utilisateur_id IS NULL
  AND email IS NOT NULL
  AND trim(email) <> '';

CREATE UNIQUE INDEX IF NOT EXISTS idx_client_utilisateur_actif
    ON client(utilisateur_id)
    WHERE utilisateur_id IS NOT NULL AND deleted_at IS NULL;

CREATE INDEX IF NOT EXISTS idx_client_utilisateur
    ON client(utilisateur_id);

-- Personal profile and preferences. The role stays in role_id and
-- must never be editable from the profile form.
ALTER TABLE utilisateur ADD COLUMN telephone TEXT;
ALTER TABLE utilisateur ADD COLUMN adresse TEXT;
ALTER TABLE utilisateur ADD COLUMN ville TEXT;
ALTER TABLE utilisateur ADD COLUMN notifications_email INTEGER NOT NULL DEFAULT 1;
ALTER TABLE utilisateur ADD COLUMN langue TEXT NOT NULL DEFAULT 'fr';

-- Free personalisation message attached to a product line.
ALTER TABLE commande_detail ADD COLUMN personnalisation TEXT;

-- Activity timeline stored in the existing historique table.
CREATE INDEX IF NOT EXISTS idx_historique_utilisateur_date
    ON historique(utilisateur_id, date_action);
