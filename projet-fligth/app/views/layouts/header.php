<?php
$utilisateur = $utilisateur ?? \App\Utils\AuthContext::user();

$prenomUtilisateur = '';
$roleUtilisateur = '';

if (isset($utilisateur) && is_array($utilisateur)) {
    $prenomUtilisateur = (string) ($utilisateur['prenom'] ?? $utilisateur['nom'] ?? '');
    $roleUtilisateur = strtoupper((string) ($utilisateur['role'] ?? ''));
}

$initiale = $prenomUtilisateur !== ''
    ? strtoupper(mb_substr($prenomUtilisateur, 0, 1))
    : '?';
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Memories</title>

    <link rel="stylesheet" href="/css/user.css">
</head>

<body>

<div class="app-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="main-area">

        <header class="topbar">

            <h2>My Memories</h2>

            <div class="user-info">
                <span>
                    Bonjour, <?= htmlspecialchars(
                        $prenomUtilisateur !== '' ? $prenomUtilisateur : 'Visiteur',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                    <?php if ($roleUtilisateur !== ''): ?>
                        (<?= htmlspecialchars($roleUtilisateur, ENT_QUOTES, 'UTF-8'); ?>)
                    <?php endif; ?>
                </span>
                <div class="avatar"><?= htmlspecialchars($initiale, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>

        </header>

        <main class="main-content">