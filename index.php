<?php
declare(strict_types=1);

/**
 * Point d'entrée de l'application « Services pour les étudiants ».
 * Cette page sera remplacée par le vrai routeur au fil du développement.
 */

$appName = 'Services pour les étudiants';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body {
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            background: #f4f6fb;
            color: #1f2937;
            display: flex;
            min-height: 100vh;
            margin: 0;
            align-items: center;
            justify-content: center;
        }
        main {
            background: #fff;
            padding: 2.5rem 3rem;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(31, 41, 55, .12);
            text-align: center;
            max-width: 520px;
        }
        h1 { margin: 0 0 .75rem; font-size: 1.6rem; }
        p  { margin: 0; color: #6b7280; line-height: 1.5; }
    </style>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Le projet est initialisé. Les fonctionnalités arrivent bientôt.</p>
    </main>
</body>
</html>
