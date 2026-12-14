<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\DemandeRepository;
use App\Repository\NotificationRepository;
use App\Repository\ReclamationRepository;

/**
 * Notifications email envoyees aux etudiants (E10).
 *
 * Chaque envoi est journalise dans la table NOTIFICATION (statut EN_ATTENTE,
 * puis ENVOYE ou ECHEC avec le message d'erreur). Un echec d'envoi ne leve
 * JAMAIS d'exception : la decision metier (demande enregistree, acceptee,
 * refusee, reponse a une reclamation) reste valide (ENF-08).
 *
 * Utilisation depuis un controleur :
 *   (new NotificationService())->confirmationSoumission($demandeId);
 *   (new NotificationService())->acceptation($demandeId);   // apres acceptation (E7)
 *   (new NotificationService())->refus($demandeId);         // apres refus avec motif (E7)
 *
 * Chaque methode retourne true si l'email est parti, false sinon.
 */
class NotificationService
{
    private MailService $mail;
    private NotificationRepository $notifications;
    private DemandeRepository $demandes;
    private ReclamationRepository $reclamations;

    public function __construct(
        ?MailService $mail = null,
        ?NotificationRepository $notifications = null,
        ?DemandeRepository $demandes = null,
        ?ReclamationRepository $reclamations = null
    ) {
        $this->mail = $mail ?? new MailService();
        $this->notifications = $notifications ?? new NotificationRepository();
        $this->demandes = $demandes ?? new DemandeRepository();
        $this->reclamations = $reclamations ?? new ReclamationRepository();
    }

    /**
     * Email de confirmation de soumission avec numero et lien de suivi (EF-12, RG-10).
     */
    public function confirmationSoumission(int $demandeId): bool
    {
        $demande = $this->demandes->trouverAvecEtudiant($demandeId);

        if ($demande === null) {
            return false;
        }

        $message = $this->salutation($demande)
            . "Votre demande de « {$demande['type_document']} » a bien été enregistrée"
            . ' le ' . $this->date($demande['date_soumission']) . ".\n\n"
            . "Numéro de suivi : {$demande['numero_suivi']}\n\n"
            . "Vous pouvez suivre l'avancement de votre demande à tout moment :\n"
            . $this->lienSuivi($demande['numero_suivi']) . "\n"
            . "(munissez-vous de votre numéro de suivi et de votre adresse email universitaire)\n\n"
            . $this->signature();

        return $this->envoyer([
            'demande_id'   => $demandeId,
            'destinataire' => $demande['email'],
            'type'         => 'CONFIRMATION_SOUMISSION',
            'sujet'        => 'Demande enregistrée - ' . $demande['numero_suivi'],
            'message'      => $message,
        ]);
    }

    /**
     * Email d'acceptation, avec le document en piece jointe s'il a ete televerse (EF-36, RG-22).
     */
    public function acceptation(int $demandeId): bool
    {
        $demande = $this->demandes->trouverAvecEtudiant($demandeId);

        if ($demande === null) {
            return false;
        }

        $document = $this->demandes->documentDeLaDemande($demandeId);
        $piecesJointes = [];

        if ($document !== null) {
            $piecesJointes[] = [
                'chemin' => $this->cheminDocument($document['chemin_stockage']),
                'nom'    => $document['nom_fichier'],
                'type'   => $document['type_mime'] ?: 'application/octet-stream',
            ];
        }

        $message = $this->salutation($demande)
            . "Bonne nouvelle : votre demande de « {$demande['type_document']} »"
            . " (n° {$demande['numero_suivi']}) a été acceptée.\n\n"
            . ($document !== null
                ? "Vous trouverez le document en pièce jointe de cet email.\n\n"
                : "Le document est disponible auprès du service de scolarité.\n\n")
            . "Suivi de la demande : " . $this->lienSuivi($demande['numero_suivi']) . "\n\n"
            . $this->signature();

        return $this->envoyer([
            'demande_id'   => $demandeId,
            'destinataire' => $demande['email'],
            'type'         => 'ACCEPTATION',
            'sujet'        => 'Demande acceptée - ' . $demande['numero_suivi'],
            'message'      => $message,
        ], $piecesJointes);
    }

    /**
     * Email de refus avec le motif et le numero de suivi (EF-37, RG-23).
     */
    public function refus(int $demandeId): bool
    {
        $demande = $this->demandes->trouverAvecEtudiant($demandeId);

        if ($demande === null) {
            return false;
        }

        $motif = trim((string) $demande['motif_refus']) ?: 'Non précisé.';

        $message = $this->salutation($demande)
            . "Votre demande de « {$demande['type_document']} »"
            . " (n° {$demande['numero_suivi']}) n'a pas pu être acceptée.\n\n"
            . "Motif du refus :\n{$motif}\n\n"
            . "Si vous pensez qu'il s'agit d'une erreur, vous pouvez déposer une réclamation :\n"
            . $this->url('/reclamation') . "\n\n"
            . $this->signature();

        return $this->envoyer([
            'demande_id'   => $demandeId,
            'destinataire' => $demande['email'],
            'type'         => 'REFUS',
            'sujet'        => 'Demande refusée - ' . $demande['numero_suivi'],
            'message'      => $message,
        ]);
    }

    /**
     * Email transmettant la reponse de l'administration a une reclamation (EF-43).
     */
    public function reponseReclamation(int $reclamationId, int $reponseId, string $contenu): bool
    {
        $reclamation = $this->reclamations->trouverParId($reclamationId);

        if ($reclamation === null) {
            return false;
        }

        $statuts = [
            'EN_ATTENTE' => 'en attente',
            'EN_COURS'   => 'en cours de traitement',
            'TRAITEE'    => 'traitée',
        ];

        $message = $this->salutation($reclamation)
            . "Le service de scolarité a répondu à votre réclamation {$reclamation['reference']} :\n\n"
            . trim($contenu) . "\n\n"
            . 'Statut de la réclamation : ' . ($statuts[$reclamation['statut']] ?? $reclamation['statut']) . ".\n\n"
            . $this->signature();

        $envoye = $this->envoyer([
            'reclamation_id' => $reclamationId,
            'destinataire'   => $reclamation['email'],
            'type'           => 'REPONSE_RECLAMATION',
            'sujet'          => 'Réponse à votre réclamation ' . $reclamation['reference'],
            'message'        => $message,
        ]);

        if ($envoye) {
            $this->reclamations->marquerReponseEnvoyee($reponseId);
        }

        return $envoye;
    }

    /**
     * Journalise puis envoie ; ne leve jamais d'exception (ENF-08).
     */
    private function envoyer(array $notification, array $piecesJointes = []): bool
    {
        try {
            $id = $this->notifications->creer($notification);
        } catch (\Throwable $exception) {
            error_log('[notification] journalisation impossible : ' . $exception->getMessage());

            return false;
        }

        try {
            $this->mail->envoyer(
                $notification['destinataire'],
                $notification['sujet'],
                $notification['message'],
                $piecesJointes
            );
            $this->notifications->marquerEnvoyee($id);

            return true;
        } catch (\Throwable $exception) {
            error_log('[notification] echec d\'envoi #' . $id . ' : ' . $exception->getMessage());

            try {
                $this->notifications->marquerEchec($id, $exception->getMessage());
            } catch (\Throwable $ignoree) {
                // Rien de plus a faire : l'echec est deja dans le log PHP.
            }

            return false;
        }
    }

    private function salutation(array $personne): string
    {
        return 'Bonjour ' . trim($personne['prenom'] . ' ' . $personne['nom']) . ",\n\n";
    }

    private function signature(): string
    {
        return "Cordialement,\n" . config('mail.from_name', 'Service de scolarité') . "\n\n"
            . "Cet email est envoyé automatiquement, merci de ne pas y répondre.";
    }

    /**
     * Lien direct vers la page de suivi, numero deja rempli (EF-12, RG-10).
     * L'email reste a saisir par l'etudiant : il n'apparait jamais dans l'URL.
     */
    private function lienSuivi(string $numeroSuivi): string
    {
        return $this->url('/suivi?numero=' . rawurlencode($numeroSuivi));
    }

    /**
     * URL absolue pour un email. Pendant une requete web, on reprend l'adresse
     * reelle du site (y compris un sous-dossier XAMPP) ; en ligne de commande,
     * on utilise APP_URL.
     */
    private function url(string $chemin): string
    {
        $hote = (string) ($_SERVER['HTTP_HOST'] ?? '');

        if ($hote !== '' && preg_match('/^[A-Za-z0-9.\-]+(:[0-9]+)?$/', $hote) && function_exists('base_path')) {
            $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';

            return ($https ? 'https' : 'http') . '://' . $hote . base_path() . $chemin;
        }

        return rtrim((string) config('app.url', 'http://localhost:8000'), '/') . $chemin;
    }

    private function date(string $date): string
    {
        $horodatage = strtotime($date);

        return $horodatage ? date('d/m/Y à H:i', $horodatage) : $date;
    }

    /**
     * Le chemin stocke peut etre absolu ou relatif a la racine du projet.
     */
    private function cheminDocument(string $chemin): string
    {
        if (is_file($chemin)) {
            return $chemin;
        }

        return dirname(__DIR__, 2) . '/' . ltrim($chemin, '/\\');
    }
}
