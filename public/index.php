<?php
declare(strict_types=1);

use App\Controller\DemandeController;
use App\Controller\PageController;

/**
 * Point d'entree unique de l'application.
 *
 * C'est ce dossier (public/) qui doit etre expose par le serveur web.
 *   Developpement : php -S localhost:8000 -t public public/router.php
 */

require dirname(__DIR__) . '/config/bootstrap.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = rtrim((string) $uri, '/');

if ($uri === '') {
    $uri = '/';
}

$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$routes = [
    'GET' => [
        '/'                 => [PageController::class, 'accueil'],
        '/demande'          => [DemandeController::class, 'formulaire'],
        '/demande/document' => [DemandeController::class, 'document'],
        '/demande/succes'   => [DemandeController::class, 'succes'],
        '/demande/annuler'  => [DemandeController::class, 'annuler'],
        '/suivi'            => [PageController::class, 'suivi'],
        '/reclamation'      => [PageController::class, 'reclamation'],
    ],
    'POST' => [
        '/demande/verifier'    => [DemandeController::class, 'verifier'],
        '/demande/enregistrer' => [DemandeController::class, 'enregistrer'],
    ],
];

$action = $routes[$methode][$uri] ?? null;

if ($action === null) {
    http_response_code(404);
    view('errors/404', ['pageTitle' => 'Page introuvable']);
    exit;
}

[$classe, $methodeControleur] = $action;

$controleur = new $classe();
$controleur->$methodeControleur();
