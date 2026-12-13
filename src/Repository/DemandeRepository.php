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

    /**
     * Suivi public : la demande n'est renvoyee que si le numero de suivi ET l'email
     * institutionnel correspondent au meme dossier (EF-13, EF-14, RG-11).
     */
    public function trouverPourSuivi(string $numeroSuivi, string $email): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT d.id, d.etudiant_id, d.numero_suivi, d.date_soumission, d.statut,
                    d.motif_refus, d.date_traitement, t.libelle AS type_document
             FROM demande d
             INNER JOIN etudiant e ON e.id = d.etudiant_id
             INNER JOIN type_document t ON t.id = d.type_document_id
             WHERE d.numero_suivi = :numero_suivi AND e.email = :email
             LIMIT 1'
        );
        $requete->execute(['numero_suivi' => $numeroSuivi, 'email' => $email]);

        $demande = $requete->fetch();

        return $demande ?: null;
    }

    /**
     * Demande avec l'etudiant et le type de document (utilise pour les emails).
     */
    public function trouverAvecEtudiant(int $id): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT d.id, d.numero_suivi, d.date_soumission, d.statut, d.motif_refus,
                    d.date_traitement, t.libelle AS type_document,
                    e.email, e.nom, e.prenom
             FROM demande d
             INNER JOIN etudiant e ON e.id = d.etudiant_id
             INNER JOIN type_document t ON t.id = d.type_document_id
             WHERE d.id = :id
             LIMIT 1'
        );
        $requete->execute(['id' => $id]);

        $demande = $requete->fetch();

        return $demande ?: null;
    }

    /**
     * Document televerse pour une demande acceptee (EF-32), ou null.
     */
    public function documentDeLaDemande(int $demandeId): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, nom_fichier, chemin_stockage, type_mime, taille
             FROM document WHERE demande_id = :demande_id LIMIT 1'
        );
        $requete->execute(['demande_id' => $demandeId]);

        $document = $requete->fetch();

        return $document ?: null;
    }
}
