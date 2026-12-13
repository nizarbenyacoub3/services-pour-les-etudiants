<?php
declare(strict_types=1);

namespace App\Repository;

use InvalidArgumentException;
use PDO;

/**
 * Journal des notifications email (table NOTIFICATION, ENF-08).
 */
class NotificationRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * Cree la notification au statut EN_ATTENTE, avant la tentative d'envoi.
     *
     * Une notification concerne soit une demande, soit une reclamation (contrainte XOR
     * verifiee ici, car MariaDB ne permet pas le CHECK sur les cles etrangeres).
     *
     * @param array $notification demande_id, reclamation_id, destinataire, type, sujet, message
     */
    public function creer(array $notification): int
    {
        $demandeId = $notification['demande_id'] ?? null;
        $reclamationId = $notification['reclamation_id'] ?? null;

        if (($demandeId === null) === ($reclamationId === null)) {
            throw new InvalidArgumentException(
                'Une notification concerne soit une demande, soit une réclamation.'
            );
        }

        $requete = $this->pdo->prepare(
            'INSERT INTO notification (demande_id, reclamation_id, destinataire, type, sujet, message, statut_envoi)
             VALUES (:demande_id, :reclamation_id, :destinataire, :type, :sujet, :message, :statut_envoi)'
        );

        $requete->execute([
            'demande_id'     => $demandeId,
            'reclamation_id' => $reclamationId,
            'destinataire'   => $notification['destinataire'],
            'type'           => $notification['type'],
            'sujet'          => $notification['sujet'],
            'message'        => $notification['message'],
            'statut_envoi'   => 'EN_ATTENTE',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function marquerEnvoyee(int $id): void
    {
        $requete = $this->pdo->prepare(
            'UPDATE notification SET statut_envoi = :statut, date_envoi = NOW(), message_erreur = NULL
             WHERE id = :id'
        );
        $requete->execute(['statut' => 'ENVOYE', 'id' => $id]);
    }

    public function marquerEchec(int $id, string $erreur): void
    {
        $requete = $this->pdo->prepare(
            'UPDATE notification SET statut_envoi = :statut, message_erreur = :erreur WHERE id = :id'
        );
        $requete->execute([
            'statut' => 'ECHEC',
            'erreur' => mb_substr($erreur, 0, 2000),
            'id'     => $id,
        ]);
    }

    public function pourReclamation(int $reclamationId): array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, type, sujet, date_envoi, statut_envoi, message_erreur
             FROM notification WHERE reclamation_id = :reclamation_id ORDER BY id'
        );
        $requete->execute(['reclamation_id' => $reclamationId]);

        return $requete->fetchAll();
    }

    public function pourDemande(int $demandeId): array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, type, sujet, date_envoi, statut_envoi, message_erreur
             FROM notification WHERE demande_id = :demande_id ORDER BY id'
        );
        $requete->execute(['demande_id' => $demandeId]);

        return $requete->fetchAll();
    }
}
