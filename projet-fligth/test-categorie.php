<?php

require __DIR__ . '/vendor/autoload.php';

use App\Model\Categorie;

$db = new PDO('sqlite:/tmp/my_memories_test.sqlite');

$db->setAttribute(
    PDO::ATTR_ERRMODE,
    PDO::ERRMODE_EXCEPTION
);

$db->exec('PRAGMA foreign_keys = ON');

$model = new Categorie($db);

$utilisateurId = 1;

$db->beginTransaction();

try {

    echo "\n=== TEST 1 : LISTE ===\n";

    print_r($model->getAll($utilisateurId));

    echo "\n=== TEST 2 : AJOUT ===\n";

    $nom = 'Musique ' . bin2hex(random_bytes(4));

    $model->ajouter($nom, $utilisateurId);

    $id = (int) $db->lastInsertId();

    echo "Catégorie ajoutée : $id\n";

    echo "\n=== TEST 3 : MODIFICATION ===\n";

    $model->modifier(
        $id,
        'Musique modifiée ' . $id,
        $utilisateurId
    );

    print_r($model->getById($id, $utilisateurId));

    echo "\n=== TEST 4 : RECHERCHE ===\n";

    print_r($model->getAll($utilisateurId, 'Musique'));

    echo "\n=== TEST 5 : AUTORISATION ===\n";

    if ($model->getById($id, 2) !== null) {
        throw new RuntimeException('Accès interdit non bloqué');
    }

    if ($model->supprimer($id, 2)) {
        throw new RuntimeException('Suppression non autorisée');
    }

    echo "Accès du deuxième utilisateur refusé.\n";

    echo "\n=== TEST 6 : SUPPRESSION ===\n";

    if (!$model->supprimer($id, $utilisateurId)) {
        throw new RuntimeException('Suppression échouée');
    }

    echo "Catégorie supprimée.\n";

    echo "\n=== FIN DES TESTS ===\n";

} catch (Throwable $e) {

    echo "ERREUR : " . $e->getMessage() . "\n";

} finally {

    $db->rollBack();
}
