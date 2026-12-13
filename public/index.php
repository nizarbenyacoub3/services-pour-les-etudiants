<?php
declare(strict_types=1);

use App\Controller\AdminAuthController;
use App\Controller\AdminDemandeController;
use App\Controller\AdminHistoriqueController;
use App\Controller\AdminReclamationController;
use App\Controller\AdminDashboardController;
use App\Controller\DemandeController;
use App\Controller\PageController;
use App\Controller\ReclamationController;
use App\Controller\SuiviController;

/**
 * Point d'entree unique de l'application.
 *
 * C'est ce dossier (public/) qui doit etre expose par le serveur web.
 *   Developpement : php -S localhost:8000 -t public public/router.php
 */

require dirname(__DIR__) . '/config/bootstrap.php';


$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = (string) $uri;

// Déterminer le chemin de base du projet.
$basePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath = rtrim($basePath, '/');

// Retirer le chemin du projet pour retrouver la route.
if ($basePath !== '' && $basePath !== '/' && strpos($uri, $basePath) === 0) {
    $uri = substr($uri, strlen($basePath));
}

// Normaliser l'URL.
$uri = rtrim($uri, '/');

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
        '/suivi'            => [SuiviController::class, 'formulaire'],

        '/reclamation'        => [ReclamationController::class, 'formulaire'],
        '/reclamation/succes' => [ReclamationController::class, 'succes'],

        '/admin'      => [AdminAuthController::class, 'accueil'],
        '/admin/login' => [AdminAuthController::class, 'formulaire'],
        '/admin/dashboard' => [AdminDashboardController::class, 'index'],

        '/admin/demandes'         => [AdminDemandeController::class, 'liste'],
        '/admin/demandes/detail'  => [AdminDemandeController::class, 'detail'],
        '/admin/demandes/document' => [AdminDemandeController::class, 'document'],
        '/admin/historique'       => [AdminHistoriqueController::class, 'index'],

        '/admin/reclamations'        => [AdminReclamationController::class, 'liste'],
        '/admin/reclamations/detail' => [AdminReclamationController::class, 'detail'],
    ],
    'POST' => [
        '/demande/verifier'    => [DemandeController::class, 'verifier'],
        '/demande/enregistrer' => [DemandeController::class, 'enregistrer'],
        '/suivi'               => [SuiviController::class, 'rechercher'],
        '/reclamation'         => [ReclamationController::class, 'enregistrer'],

        '/admin/login'  => [AdminAuthController::class, 'connexion'],
        '/admin/logout' => [AdminAuthController::class, 'deconnexion'],

        '/admin/demandes/televerser' => [AdminDemandeController::class, 'televerser'],
        '/admin/demandes/accepter'   => [AdminDemandeController::class, 'accepter'],
        '/admin/demandes/refuser'    => [AdminDemandeController::class, 'refuser'],

        '/admin/reclamations/prendre-en-charge' => [AdminReclamationController::class, 'prendreEnCharge'],
        '/admin/reclamations/repondre'          => [AdminReclamationController::class, 'repondre'],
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
