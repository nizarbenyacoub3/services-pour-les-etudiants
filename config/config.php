<?php
declare(strict_types=1);

/**
 * Chargement de la configuration de l'application.
 *
 * Lit le fichier .env (non versionné) et expose un helper config('section.cle').
 */

$envFile = dirname(__DIR__) . '/.env';

if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");

        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

/**
 * Retourne une valeur de configuration via une clé pointée : config('db.host').
 */
function config(string $key, mixed $default = null): mixed
{
    static $settings = null;

    if ($settings === null) {
        $settings = [
            'app' => [
                'name'  => $_ENV['APP_NAME'] ?? 'Services pour les étudiants',
                'env'   => $_ENV['APP_ENV'] ?? 'local',
                'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL),
                'url'   => $_ENV['APP_URL'] ?? 'http://localhost:8000',
            ],
            'db' => [
                'host'     => $_ENV['DB_HOST'] ?? '127.0.0.1',
                'port'     => (int) ($_ENV['DB_PORT'] ?? 3306),
                'database' => $_ENV['DB_DATABASE'] ?? 'services_etudiants',
                'username' => $_ENV['DB_USERNAME'] ?? 'root',
                'password' => $_ENV['DB_PASSWORD'] ?? '',
            ],
            'mail' => [
                // log : les emails sont ecrits dans storage/mails (developpement).
                // smtp : envoi reel via le serveur SMTP configure ci-dessous.
                'driver'       => $_ENV['MAIL_DRIVER'] ?? 'log',
                'host'         => $_ENV['MAIL_HOST'] ?? '127.0.0.1',
                'port'         => (int) ($_ENV['MAIL_PORT'] ?? 587),
                'username'     => $_ENV['MAIL_USERNAME'] ?? '',
                'password'     => $_ENV['MAIL_PASSWORD'] ?? '',
                'encryption'   => strtolower($_ENV['MAIL_ENCRYPTION'] ?? 'tls'),
                'from_address' => $_ENV['MAIL_FROM_ADDRESS'] ?? 'no-reply@uae.ac.ma',
                'from_name'    => $_ENV['MAIL_FROM_NAME'] ?? 'Service de scolarité',
                'timeout'      => (int) ($_ENV['MAIL_TIMEOUT'] ?? 15),
                // Domaines acceptes pour l'adresse email de l'etudiant (EF-02, RG-04).
                // Par defaut : uniquement le domaine institutionnel.
                'allowed_domains' => array_values(array_filter(array_map(
                    static fn (string $d): string => strtolower(trim($d)),
                    explode(',', (string) ($_ENV['MAIL_ALLOWED_DOMAINS'] ?? 'etu.uae.ac.ma'))
                ))) ?: ['etu.uae.ac.ma'],
            ],
        ];
    }

    $value = $settings;

    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }

        $value = $value[$segment];
    }

    return $value;
}
