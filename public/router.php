<?php
/**
 * Routeur pour le serveur PHP integre (developpement uniquement).
 *
 * Usage : php -S localhost:8000 -t public public/router.php
 */

$chemin = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$fichier = __DIR__ . $chemin;

// Laisser le serveur integre servir les fichiers statiques (css, js, images).
if ($chemin !== '/' && is_file($fichier)) {
    return false;
}

require __DIR__ . '/index.php';
