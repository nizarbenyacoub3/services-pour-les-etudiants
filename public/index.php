<?php
declare(strict_types=1);

/**
 * Point d'entrée unique de l'application « Services pour les étudiants ».
 *
 * C'est ce dossier (public/) qui doit être exposé par le serveur web.
 *   Développement : php -S localhost:8000 -t public
 */

require dirname(__DIR__) . '/config/config.php';

$appName = (string) config('app.name', 'Services pour les étudiants');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <main class="welcome">
        <h1><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Le projet est initialisé. Les fonctionnalités arrivent bientôt.</p>
    </main>
</body>
</html>
