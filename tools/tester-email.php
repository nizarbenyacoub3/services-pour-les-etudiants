<?php
declare(strict_types=1);

/**
 * Envoi d'un email de test pour verifier la configuration MAIL_* du .env (E10-1).
 *
 * Usage :
 *   php tools/tester-email.php <adresse_destinataire>
 *
 * Exemple :
 *   php tools/tester-email.php prenom.nom@gmail.com
 *
 * Avec MAIL_DRIVER=log, l'email est ecrit dans storage/mails/ (aucun envoi reel).
 * Avec MAIL_DRIVER=smtp, il est envoye via le serveur configure ; en cas d'echec,
 * la reponse du serveur SMTP est affichee pour aider au diagnostic.
 */

use App\Service\MailService;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script s'execute en ligne de commande uniquement.\n");
}

require dirname(__DIR__) . '/config/bootstrap.php';

$destinataire = trim((string) ($argv[1] ?? ''));

if ($destinataire === '' || !filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage : php tools/tester-email.php <adresse_destinataire>\n");
    exit(1);
}

$mail = (array) config('mail', []);
$driver = (string) ($mail['driver'] ?? 'log');

echo 'Mode d\'envoi : ' . $driver;

if ($driver === 'smtp') {
    echo ' (' . $mail['host'] . ':' . $mail['port'] . ', chiffrement ' . $mail['encryption']
        . ', utilisateur ' . ($mail['username'] !== '' ? $mail['username'] : 'aucun') . ')';
}

echo "\nExpediteur   : " . $mail['from_address'] . "\nDestinataire : " . $destinataire . "\n\n";

$message = "Bonjour,\n\n"
    . "Ceci est un email de test envoyé par la plateforme « " . config('app.name') . " ».\n"
    . "Si vous le recevez, la configuration de l'envoi des emails fonctionne.\n\n"
    . 'Envoyé le ' . date('d/m/Y à H:i:s') . ".\n";

try {
    (new MailService())->envoyer($destinataire, 'Email de test - ' . config('app.name'), $message);
} catch (\Throwable $exception) {
    fwrite(STDERR, 'ECHEC : ' . $exception->getMessage() . "\n");
    exit(1);
}

if ($driver === 'smtp') {
    echo "OK : email accepte par le serveur SMTP. Verifiez la boite de reception (et les spams).\n";
} else {
    echo "OK : email ecrit dans storage/mails/ (MAIL_DRIVER=log, aucun envoi reel).\n";
}
