<?php

require __DIR__ . '/vendor/autoload.php';

use App\Model\Categorie;

$chemin = sys_get_temp_dir() . '/my_memories_test_' . bin2hex(random_bytes(4)) . '.sqlite';

$db = new PDO('sqlite:' . $chemin);

$db->setAttribute(
    PDO::ATTR_ERRMODE,
    PDO::ERRMODE_EXCEPTION
);

$db->exec('PRAGMA foreign_keys = ON');

$db->exec(
    "CREATE TABLE categorie (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nom TEXT NOT NULL COLLATE NOCASE UNIQUE,
        date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )"
);

$db->exec(
    "CREATE TABLE souvenir (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        categorie_id INTEGER NOT NULL,
        utilisateur_id INTEGER NOT NULL,
        deleted_at TEXT,
        FOREIGN KEY (categorie_id) REFERENCES categorie(id)
    )"
);

$model = new Categorie($db);

$db->beginTransaction();

try {

    echo "\n=== TEST 1 : LISTE ===\n";

    print_r($model->getAll());

    echo "\n=== TEST 2 : AJOUT ===\n";

    $nom = 'Musique ' . bin2hex(random_bytes(4));

    $model->ajouter($nom);

    $id = (int) $db->lastInsertId();

    echo "Catégorie ajoutée : $id\n";

    echo "\n=== TEST 3 : MODIFICATION ===\n";

    $model->modifier($id, 'Musique modifiée ' . $id);

    print_r($model->getById($id));

    echo "\n=== TEST 4 : RECHERCHE ===\n";

    print_r($model->getAll('Musique'));

    echo "\n=== TEST 5 : COMPTAGE ===\n";

    echo 'Total : ' . $model->compter() . "\n";

    echo "\n=== TEST 6 : SUPPRESSION ===\n";

    if (!$model->supprimer($id)) {
        throw new RuntimeException('Suppression échouée');
    }

    echo "Catégorie supprimée.\n";

    echo "\n=== FIN DES TESTS ===\n";

} catch (Throwable $e) {

    echo "ERREUR : " . $e->getMessage() . "\n";

} finally {

    $db->rollBack();

    @unlink($chemin);
}
