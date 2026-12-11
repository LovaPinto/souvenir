CREATE TABLE IF NOT EXISTS AuditLog (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    actor_user_id INTEGER,
    subject_user_id INTEGER,
    action TEXT NOT NULL,
    target_type TEXT NOT NULL,
    target_id INTEGER,
    details TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (actor_user_id) REFERENCES utilisateur(id) ON DELETE SET NULL,
    FOREIGN KEY (subject_user_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_audit_log_action
    ON AuditLog(action);

CREATE INDEX IF NOT EXISTS idx_audit_log_actor
    ON AuditLog(actor_user_id);

CREATE INDEX IF NOT EXISTS idx_audit_log_subject
    ON AuditLog(subject_user_id);

CREATE INDEX IF NOT EXISTS idx_audit_log_created_at
    ON AuditLog(created_at);
