<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;
use RuntimeException;

/**
 * Acces aux demandes de documents.
 */
class DemandeRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    public function numeroSuiviExiste(string $numeroSuivi): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT COUNT(*) FROM demande WHERE numero_suivi = :numero_suivi'
        );
        $requete->execute(['numero_suivi' => $numeroSuivi]);

        return (int) $requete->fetchColumn() > 0;
    }

    /**
     * Enregistre une demande et ses informations complementaires.
     *
     * @param array $demande      etudiant_id, type_document_id, numero_suivi
     * @param array $informations liste de ['libelle' => ..., 'valeur' => ...]
     */
    public function creer(array $demande, array $informations): int
    {
        $this->pdo->beginTransaction();

        try {
            $requete = $this->pdo->prepare(
                'INSERT INTO demande (etudiant_id, type_document_id, numero_suivi, statut)
                 VALUES (:etudiant_id, :type_document_id, :numero_suivi, :statut)'
            );

            $requete->execute([
                'etudiant_id'      => $demande['etudiant_id'],
                'type_document_id' => $demande['type_document_id'],
                'numero_suivi'     => $demande['numero_suivi'],
                'statut'           => 'EN_ATTENTE',
            ]);

            $demandeId = (int) $this->pdo->lastInsertId();

            if ($informations !== []) {
                $insertion = $this->pdo->prepare(
                    'INSERT INTO information_complementaire (demande_id, libelle, valeur)
                     VALUES (:demande_id, :libelle, :valeur)'
                );

                foreach ($informations as $information) {
                    $insertion->execute([
                        'demande_id' => $demandeId,
                        'libelle'    => $information['libelle'],
                        'valeur'     => $information['valeur'],
                    ]);
                }
            }

            $this->pdo->commit();

            return $demandeId;
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();

            throw new RuntimeException('Enregistrement de la demande impossible.', 0, $exception);
        }
    }

    public function trouverParNumeroSuivi(string $numeroSuivi): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, numero_suivi, date_soumission, statut, motif_refus, type_document_id
             FROM demande WHERE numero_suivi = :numero_suivi LIMIT 1'
        );
        $requete->execute(['numero_suivi' => $numeroSuivi]);

        $demande = $requete->fetch();

        return $demande ?: null;
    }
}
