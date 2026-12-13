<?php
declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/**
 * Envoi des emails (E10).
 *
 * Deux modes, choisis par MAIL_DRIVER dans .env :
 *   - log  : l'email complet (format .eml) est ecrit dans storage/mails/ ;
 *            pratique en developpement, aucun serveur SMTP requis.
 *   - smtp : envoi reel via un serveur SMTP (STARTTLS ou SSL, AUTH LOGIN).
 *
 * Aucune dependance externe : le client SMTP est volontairement minimal.
 * En cas d'echec, une RuntimeException est levee ; c'est NotificationService
 * qui la capture et journalise l'echec (ENF-08).
 */
class MailService
{
    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (array) config('mail', []);
    }

    /**
     * Envoie un email texte, avec pieces jointes eventuelles.
     *
     * @param array $piecesJointes liste de ['chemin' => ..., 'nom' => ..., 'type' => ...]
     *
     * @throws RuntimeException si l'envoi echoue
     */
    public function envoyer(string $destinataire, string $sujet, string $message, array $piecesJointes = []): void
    {
        if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Adresse du destinataire invalide.');
        }

        $mime = $this->construireMessage($destinataire, $sujet, $message, $piecesJointes);

        if (($this->config['driver'] ?? 'log') === 'smtp') {
            $this->envoyerSmtp($destinataire, $mime);

            return;
        }

        $this->ecrireDansLog($mime);
    }

    /**
     * Construit le message MIME complet (en-tetes + corps).
     */
    private function construireMessage(string $destinataire, string $sujet, string $message, array $piecesJointes): string
    {
        $expediteur = (string) ($this->config['from_address'] ?? 'no-reply@localhost');
        $nomExpediteur = (string) ($this->config['from_name'] ?? '');
        $domaine = substr((string) strrchr($expediteur, '@'), 1) ?: 'localhost';

        $entetes = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $this->encoderEntete($nomExpediteur) . ' <' . $expediteur . '>',
            'To: <' . $destinataire . '>',
            'Subject: ' . $this->encoderEntete($sujet),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domaine . '>',
            'MIME-Version: 1.0',
        ];

        $corpsTexte = chunk_split(base64_encode($this->normaliserFinsDeLigne($message)));

        if ($piecesJointes === []) {
            $entetes[] = 'Content-Type: text/plain; charset=UTF-8';
            $entetes[] = 'Content-Transfer-Encoding: base64';

            return implode("\r\n", $entetes) . "\r\n\r\n" . $corpsTexte;
        }

        $frontiere = 'b_' . bin2hex(random_bytes(12));
        $entetes[] = 'Content-Type: multipart/mixed; boundary="' . $frontiere . '"';

        $corps = '--' . $frontiere . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . $corpsTexte;

        foreach ($piecesJointes as $piece) {
            $chemin = (string) ($piece['chemin'] ?? '');

            if (!is_file($chemin) || !is_readable($chemin)) {
                throw new RuntimeException('Pièce jointe introuvable : ' . basename($chemin));
            }

            $nom = str_replace(['"', "\r", "\n"], '', (string) ($piece['nom'] ?? basename($chemin)));
            $type = (string) ($piece['type'] ?? 'application/octet-stream');

            $corps .= '--' . $frontiere . "\r\n"
                . 'Content-Type: ' . $type . '; name="' . $nom . '"' . "\r\n"
                . "Content-Transfer-Encoding: base64\r\n"
                . 'Content-Disposition: attachment; filename="' . $nom . '"' . "\r\n\r\n"
                . chunk_split(base64_encode((string) file_get_contents($chemin)));
        }

        $corps .= '--' . $frontiere . "--\r\n";

        return implode("\r\n", $entetes) . "\r\n\r\n" . $corps;
    }

    private function encoderEntete(string $valeur): string
    {
        $valeur = str_replace(["\r", "\n"], '', $valeur);

        return preg_match('/[^\x20-\x7E]/', $valeur)
            ? '=?UTF-8?B?' . base64_encode($valeur) . '?='
            : $valeur;
    }

    private function normaliserFinsDeLigne(string $texte): string
    {
        return preg_replace("/\r\n|\r|\n/", "\r\n", $texte) ?? $texte;
    }

    /**
     * Mode developpement : ecrit l'email dans storage/mails/AAAAMMJJ-HHMMSS-xxxx.eml.
     */
    private function ecrireDansLog(string $mime): void
    {
        $dossier = dirname(__DIR__, 2) . '/storage/mails';

        if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
            throw new RuntimeException('Impossible de créer le dossier storage/mails.');
        }

        $fichier = $dossier . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.eml';

        if (file_put_contents($fichier, $mime) === false) {
            throw new RuntimeException('Impossible d\'écrire l\'email dans storage/mails.');
        }
    }

    /**
     * Mode production : dialogue SMTP (RFC 5321) avec STARTTLS ou SSL et AUTH LOGIN.
     */
    private function envoyerSmtp(string $destinataire, string $mime): void
    {
        $hote = (string) ($this->config['host'] ?? '127.0.0.1');
        $port = (int) ($this->config['port'] ?? 587);
        $chiffrement = (string) ($this->config['encryption'] ?? 'tls');
        $delai = (int) ($this->config['timeout'] ?? 15);

        $adresse = ($chiffrement === 'ssl' ? 'ssl://' : 'tcp://') . $hote . ':' . $port;
        $flux = @stream_socket_client($adresse, $codeErreur, $messageErreur, $delai);

        if ($flux === false) {
            throw new RuntimeException('Connexion SMTP impossible (' . $hote . ':' . $port . ') : ' . $messageErreur);
        }

        stream_set_timeout($flux, $delai);

        try {
            $this->lireReponse($flux, 220);

            $nomClient = gethostname() ?: 'localhost';
            $this->commande($flux, 'EHLO ' . $nomClient, 250);

            if ($chiffrement === 'tls') {
                $this->commande($flux, 'STARTTLS', 220);

                if (!stream_socket_enable_crypto($flux, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Échec de la négociation TLS.');
                }

                $this->commande($flux, 'EHLO ' . $nomClient, 250);
            }

            $utilisateur = (string) ($this->config['username'] ?? '');

            if ($utilisateur !== '') {
                $this->commande($flux, 'AUTH LOGIN', 334);
                $this->commande($flux, base64_encode($utilisateur), 334);
                $this->commande($flux, base64_encode((string) ($this->config['password'] ?? '')), 235);
            }

            $this->commande($flux, 'MAIL FROM:<' . $this->config['from_address'] . '>', 250);
            $this->commande($flux, 'RCPT TO:<' . $destinataire . '>', [250, 251]);
            $this->commande($flux, 'DATA', 354);

            // Transparence SMTP : une ligne commencant par « . » est doublee.
            $donnees = preg_replace('/^\./m', '..', $mime) ?? $mime;
            $this->commande($flux, rtrim($donnees, "\r\n") . "\r\n.", 250);

            $this->commande($flux, 'QUIT', 221);
        } finally {
            fclose($flux);
        }
    }

    /**
     * @param resource  $flux
     * @param int|int[] $codesAttendus
     */
    private function commande($flux, string $ligne, int|array $codesAttendus): void
    {
        fwrite($flux, $ligne . "\r\n");
        $this->lireReponse($flux, $codesAttendus);
    }

    /**
     * @param resource  $flux
     * @param int|int[] $codesAttendus
     */
    private function lireReponse($flux, int|array $codesAttendus): void
    {
        $reponse = '';

        while (($ligne = fgets($flux, 515)) !== false) {
            $reponse .= $ligne;

            // Une reponse multi-lignes se termine par « 250 » (espace) et non « 250- ».
            if (strlen($ligne) < 4 || $ligne[3] === ' ') {
                break;
            }
        }

        $code = (int) substr($reponse, 0, 3);

        if (!in_array($code, (array) $codesAttendus, true)) {
            throw new RuntimeException('Réponse SMTP inattendue : ' . trim($reponse ?: 'aucune réponse'));
        }
    }
}
