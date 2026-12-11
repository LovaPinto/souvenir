-- =============================================================================
-- My Memories — Schéma complet de la base de données (SQLite, à jour)
-- -----------------------------------------------------------------------------
-- Ce fichier regroupe la création de toutes les tables, index et données de
-- base nécessaires au fonctionnement de l'application.
--
-- Utilisation :
--   sqlite3 app/database/database.sqlite < schemas.sql
--
-- Il est idempotent (IF NOT EXISTS / INSERT OR IGNORE) : il peut être rejoué
-- sur une base existante sans erreur ni perte de données.
-- =============================================================================

PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- -----------------------------------------------------------------------------
-- rôles
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    description TEXT
);

INSERT OR IGNORE INTO role (nom, description) VALUES
    ('ADMIN', 'Administrateur'),
    ('USER',  'Utilisateur standard');

-- -----------------------------------------------------------------------------
-- utilisateurs
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    role_id INTEGER REFERENCES role(id),
    status TEXT NOT NULL DEFAULT 'actif',
    email_verified_at DATETIME DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS email_change_requests (
    user_id INTEGER PRIMARY KEY,
    pending_email TEXT NOT NULL UNIQUE,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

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

-- -----------------------------------------------------------------------------
-- catégories (globales, nom unique insensible à la casse)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categorie (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL COLLATE NOCASE UNIQUE,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------------------------------------
-- souvenirs
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS souvenir (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL,
    description TEXT NOT NULL,
    lieu TEXT,
    date_souvenir TEXT NOT NULL,
    categorie_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,
    favori INTEGER NOT NULL DEFAULT 0 CHECK (favori IN (0, 1)),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT,
    deleted_at TEXT,
    UNIQUE (id, utilisateur_id),
    FOREIGN KEY (categorie_id) REFERENCES categorie(id) ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE RESTRICT
);

-- -----------------------------------------------------------------------------
-- historique des actions
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS historique (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    souvenir_id INTEGER,
    utilisateur_id INTEGER NOT NULL,
    action TEXT NOT NULL,
    date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (souvenir_id) REFERENCES souvenir(id) ON DELETE SET NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE RESTRICT
);

-- -----------------------------------------------------------------------------
-- tentatives de connexion (anti-bruteforce)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_tentatives (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    adresse_ip TEXT,
    date_tentative DATETIME DEFAULT CURRENT_TIMESTAMP,
    succes INTEGER DEFAULT 0
);

-- -----------------------------------------------------------------------------
-- réinitialisation de mot de passe
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS password_reset_rate_limits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    requester_ip TEXT NOT NULL,
    requested_at TEXT NOT NULL
);

-- -----------------------------------------------------------------------------
-- vérification d'adresse e-mail
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS email_verification_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    email TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS email_verification_rate_limits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    requester_ip TEXT NOT NULL,
    requested_at TEXT NOT NULL
);

-- -----------------------------------------------------------------------------
-- tables de suivi des migrations (bookkeeping CLI)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS _migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    applied_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    migration TEXT NOT NULL UNIQUE,
    executed_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------------------------------------
-- index
-- -----------------------------------------------------------------------------
CREATE INDEX IF NOT EXISTS idx_login_tentatives_email
    ON login_tentatives(email);

CREATE INDEX IF NOT EXISTS idx_login_tentatives_date
    ON login_tentatives(date_tentative);

CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_user
    ON password_reset_tokens(user_id);

CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_expiry
    ON password_reset_tokens(expires_at);

CREATE INDEX IF NOT EXISTS idx_password_reset_rate_ip_time
    ON password_reset_rate_limits(requester_ip, requested_at);

CREATE INDEX IF NOT EXISTS idx_email_verification_tokens_user
    ON email_verification_tokens(user_id);

CREATE INDEX IF NOT EXISTS idx_email_verification_tokens_expiry
    ON email_verification_tokens(expires_at);

CREATE INDEX IF NOT EXISTS idx_email_verification_rate_ip_time
    ON email_verification_rate_limits(requester_ip, requested_at);

CREATE INDEX IF NOT EXISTS idx_audit_log_action
    ON AuditLog(action);

CREATE INDEX IF NOT EXISTS idx_audit_log_actor
    ON AuditLog(actor_user_id);

CREATE INDEX IF NOT EXISTS idx_audit_log_subject
    ON AuditLog(subject_user_id);

CREATE INDEX IF NOT EXISTS idx_audit_log_created_at
    ON AuditLog(created_at);

CREATE INDEX IF NOT EXISTS idx_souvenir_utilisateur
    ON souvenir(utilisateur_id);

CREATE INDEX IF NOT EXISTS idx_souvenir_categorie
    ON souvenir(categorie_id);

CREATE INDEX IF NOT EXISTS idx_souvenir_date
    ON souvenir(date_souvenir);

-- -----------------------------------------------------------------------------
-- données de base : catégories par défaut
-- -----------------------------------------------------------------------------
INSERT OR IGNORE INTO categorie (nom) VALUES
    ('Famille'),
    ('Voyage'),
    ('Amis'),
    ('Travail'),
    ('Études'),
    ('Loisirs');

COMMIT;
