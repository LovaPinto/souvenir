
CREATE TABLE IF NOT EXISTS login_tentatives (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    adresse_ip TEXT,
    date_tentative DATETIME DEFAULT CURRENT_TIMESTAMP,
    succes INTEGER DEFAULT 0
);

CREATE INDEX IF NOT EXISTS idx_login_tentatives_email
ON login_tentatives(email);

CREATE INDEX IF NOT EXISTS idx_login_tentatives_date
ON login_tentatives(date_tentative);
