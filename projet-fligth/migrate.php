
<?php

// ============================================
// CONFIGURATION DE LA BASE DE DONNEES
// ============================================

$dbPath = __DIR__ . '/app/database/database.sqlite';
$migrationsPath = __DIR__ . '/app/migrations';

// Créer le dossier database s'il n'existe pas
if (!is_dir(dirname($dbPath))) {
    mkdir(dirname($dbPath), 0777, true);
}

// Connexion SQLite
try {
    $pdo = new PDO('sqlite:' . $dbPath);

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

    // Activer les clés étrangères
    $pdo->exec('PRAGMA foreign_keys = ON');

    echo "Connexion SQLite réussie.\n";

} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage() . "\n");
}


// ============================================
// CREATION DE LA TABLE MIGRATIONS
// ============================================

$sql = "
    CREATE TABLE IF NOT EXISTS migrations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        migration TEXT NOT NULL UNIQUE,
        executed_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
";

$pdo->exec($sql);


// ============================================
// RECUPERATION DES FICHIERS SQL
// ============================================

if (!is_dir($migrationsPath)) {
    die("Le dossier migrations n'existe pas.\n");
}

$files = glob($migrationsPath . '/*.sql');

sort($files);

if (empty($files)) {
    echo "Aucune migration trouvee.\n";
    exit;
}


// ============================================
// EXECUTION DES MIGRATIONS
// ============================================

foreach ($files as $file) {

    $migrationName = basename($file);

    // Vérifier si la migration a déjà été exécutée
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM migrations
        WHERE migration = :migration
    ");

    $stmt->execute([
        ':migration' => $migrationName
    ]);

    $alreadyExecuted = (int) $stmt->fetchColumn();

    if ($alreadyExecuted > 0) {
        echo "[IGNORE] $migrationName déjà exécutée.\n";
        continue;
    }

    echo "[EXECUTION] $migrationName ...\n";

    // Lire le contenu du fichier SQL
    $sql = file_get_contents($file);

    if ($sql === false) {
        echo "[ERREUR] Impossible de lire $migrationName.\n";
        exit(1);
    }

    try {

        // Exécuter la migration et enregistrer son nom
        $pdo->beginTransaction();

        $pdo->exec($sql);

        $stmt = $pdo->prepare("
            INSERT INTO migrations (migration)
            VALUES (:migration)
        ");

        $stmt->execute([
            ':migration' => $migrationName
        ]);

        $pdo->commit();

        echo "[OK] $migrationName exécutée avec succès.\n";

    } catch (PDOException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        echo "[ERREUR] Migration $migrationName échouée.\n";
        echo $e->getMessage() . "\n";

        exit(1);
    }
}

echo "\nToutes les migrations sont terminées.\n";
