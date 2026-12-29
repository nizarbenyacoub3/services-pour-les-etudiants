<?php
declare(strict_types=1);

/**
 * Initialisation commune : configuration, PDO, session, autoload et petits helpers.
 *
 * Ce fichier est charge par public/index.php. Il est volontairement simple :
 * pas de conteneur d'injection, pas de framework.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

// Afficher les erreurs uniquement en local (APP_DEBUG=true dans .env).
if ((bool) config('app.debug', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

// Autoload PSR-4 App\ -> src/ (Composer si present, sinon repli maison).
$vendorAutoload = dirname(__DIR__) . '/vendor/autoload.php';

if (is_file($vendorAutoload)) {
    require $vendorAutoload;
} else {
    spl_autoload_register(static function (string $classe): void {
        $prefixe = 'App\\';

        if (strncmp($classe, $prefixe, strlen($prefixe)) !== 0) {
            return;
        }

        $chemin = dirname(__DIR__) . '/src/'
            . str_replace('\\', '/', substr($classe, strlen($prefixe)))
            . '.php';

        if (is_file($chemin)) {
            require $chemin;
        }
    });
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Echappe une valeur pour l'affichage HTML.
 */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}


/**
 * Chemin de base de l'application (sous-dossier du projet), sans slash final.
 *
 * Exemple : "/services-pour-les-etudiants/public" si le projet est dans un
 * sous-dossier de htdocs, ou "" s'il est servi a la racine du serveur.
 */
function base_path(): string
{
    $basePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath = rtrim($basePath, '/');

    return ($basePath === '/' || $basePath === '.') ? '' : $basePath;
}

/**
 * Construit une URL vers l'application en conservant le chemin du projet.
 */
function url(string $chemin = '/'): string
{
    return base_path() . '/' . ltrim($chemin, '/');
}

/**
 * Redirection HTTP puis arret du script.
 */
function redirect(string $chemin): void
{
    header('Location: ' . url($chemin));
    exit;
}


/**
 * Enregistre un message flash pour la prochaine page.
 *
 * @param string $type  success, danger, warning ou info (classes Bootstrap).
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Recupere puis vide les messages flash.
 */
function recuperer_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

/**
 * Jeton CSRF de la session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verifie le jeton CSRF envoye par un formulaire.
 */
function csrf_valide(?string $token): bool
{
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Conserve les valeurs saisies pour les reafficher apres une erreur.
 */
function garder_old(array $donnees): void
{
    $_SESSION['old'] = $donnees;
}

/**
 * Valeur d'un champ deja saisi (ou valeur par defaut).
 */
function old(string $cle, string $defaut = ''): string
{
    $anciennes = $_SESSION['old'] ?? [];

    return isset($anciennes[$cle]) ? (string) $anciennes[$cle] : $defaut;
}

/**
 * Valeur d'un champ complementaire deja saisi pour un type de document.
 */
function old_champ(string $code, string $nom, string $defaut = ''): string
{
    $anciennes = $_SESSION['old']['champs'][$code] ?? [];

    return isset($anciennes[$nom]) ? (string) $anciennes[$nom] : $defaut;
}

/**
 * Oublie les valeurs saisies.
 */
function oublier_old(): void
{
    unset($_SESSION['old']);
}

/**
 * Verifie que l'adresse email appartient a un domaine autorise (EF-02, RG-04).
 *
 * Les domaines sont configurables via MAIL_ALLOWED_DOMAINS (par defaut :
 * etu.uae.ac.ma uniquement).
 */
function email_institutionnel_valide(string $email): bool
{
    $domaines = (array) config('mail.allowed_domains', ['etu.uae.ac.ma']);
    $motif = '/^[a-z0-9._%+\-]+@('
        . implode('|', array_map(static fn (string $d): string => preg_quote($d, '/'), $domaines))
        . ')$/';

    return (bool) preg_match($motif, strtolower(trim($email)));
}

/**
 * Domaines acceptes, formates pour un message d'erreur : "@etu.uae.ac.ma".
 */
function domaines_email_autorises(): string
{
    $domaines = (array) config('mail.allowed_domains', ['etu.uae.ac.ma']);

    return implode(', ', array_map(static fn (string $d): string => '@' . $d, $domaines));
}

/**
 * Affiche une vue entouree du layout commun (header + footer).
 */
function view(string $template, array $donnees = []): void
{
    $pageTitle = $donnees['pageTitle'] ?? config('app.name', 'Services pour les etudiants');

    extract($donnees, EXTR_SKIP);

    require dirname(__DIR__) . '/views/partials/header.php';
    require dirname(__DIR__) . '/views/' . $template . '.php';
    require dirname(__DIR__) . '/views/partials/footer.php';
}

/**
 * Affiche une page de l'espace administrateur
 * avec sa propre mise en page.
 */
function admin_view(string $template, array $donnees = []): void
{
    $pageTitle = $donnees['pageTitle'] ?? 'Administration';

    extract($donnees, EXTR_SKIP);

    require __DIR__ . '/../views/admin/partials/header.php';
    require __DIR__ . '/../views/admin/partials/sidebar.php';
    require __DIR__ . '/../views/admin/' . $template . '.php';
    require __DIR__ . '/../views/admin/partials/footer.php';
}

