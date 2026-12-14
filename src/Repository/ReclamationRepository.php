<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;
use RuntimeException;

/**
 * Acces aux reclamations et a leurs reponses (E4, E9).
 */
class ReclamationRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    public function referenceExiste(string $reference): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT COUNT(*) FROM reclamation WHERE reference = :reference'
        );
        $requete->execute(['reference' => $reference]);

        return (int) $requete->fetchColumn() > 0;
    }

    /**
     * Enregistre une reclamation au statut EN_ATTENTE (EF-21, EF-22, RG-31).
     *
     * @param array $reclamation etudiant_id, demande_id (ou null), reference, motif, description
     */
    public function creer(array $reclamation): int
    {
        $requete = $this->pdo->prepare(
            'INSERT INTO reclamation (etudiant_id, demande_id, reference, motif, description, statut)
             VALUES (:etudiant_id, :demande_id, :reference, :motif, :description, :statut)'
        );

        $requete->execute([
            'etudiant_id' => $reclamation['etudiant_id'],
            'demande_id'  => $reclamation['demande_id'],
            'reference'   => $reclamation['reference'],
            'motif'       => $reclamation['motif'],
            'description' => $reclamation['description'],
            'statut'      => 'EN_ATTENTE',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Liste des reclamations pour l'administration (EF-41), les plus recentes d'abord.
     */
    public function lister(?string $statut = null): array
    {
        $sql = 'SELECT r.id, r.reference, r.date_depot, r.motif, r.statut,
                       e.email, e.nom, e.prenom, d.numero_suivi
                FROM reclamation r
                INNER JOIN etudiant e ON e.id = r.etudiant_id
                LEFT JOIN demande d ON d.id = r.demande_id';
        $parametres = [];

        if ($statut !== null) {
            $sql .= ' WHERE r.statut = :statut';
            $parametres['statut'] = $statut;
        }

        $sql .= ' ORDER BY r.date_depot DESC, r.id DESC';

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    /**
     * Nombre de reclamations par statut (pour les filtres de la liste).
     *
     * @return array<string, int>
     */
    public function compterParStatut(): array
    {
        $requete = $this->pdo->query('SELECT statut, COUNT(*) AS total FROM reclamation GROUP BY statut');
        $totaux = ['EN_ATTENTE' => 0, 'EN_COURS' => 0, 'TRAITEE' => 0];

        foreach ($requete->fetchAll() as $ligne) {
            $totaux[$ligne['statut']] = (int) $ligne['total'];
        }

        return $totaux;
    }

    /**
     * Detail d'une reclamation avec l'etudiant et le dossier associe (EF-42).
     */
    public function trouverParId(int $id): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT r.id, r.reference, r.date_depot, r.motif, r.description, r.statut,
                    r.date_traitement, r.demande_id,
                    e.email, e.nom, e.prenom, e.numero_apogee, e.filiere, e.niveau,
                    d.numero_suivi, d.statut AS demande_statut, d.date_soumission AS demande_date,
                    d.motif_refus AS demande_motif_refus, t.libelle AS demande_type
             FROM reclamation r
             INNER JOIN etudiant e ON e.id = r.etudiant_id
             LEFT JOIN demande d ON d.id = r.demande_id
             LEFT JOIN type_document t ON t.id = d.type_document_id
             WHERE r.id = :id
             LIMIT 1'
        );
        $requete->execute(['id' => $id]);

        $reclamation = $requete->fetch();

        return $reclamation ?: null;
    }

    /**
     * Historique des reponses apportees a une reclamation (EF-45).
     */
    public function reponses(int $reclamationId): array
    {
        $requete = $this->pdo->prepare(
            'SELECT rr.id, rr.contenu, rr.date_reponse, rr.envoye_par_email, a.nom AS administrateur
             FROM reponse_reclamation rr
             INNER JOIN administrateur a ON a.id = rr.administrateur_id
             WHERE rr.reclamation_id = :reclamation_id
             ORDER BY rr.date_reponse ASC, rr.id ASC'
        );
        $requete->execute(['reclamation_id' => $reclamationId]);

        return $requete->fetchAll();
    }

    /**
     * Prise en charge : EN_ATTENTE -> EN_COURS (EF-44). Retourne false si la
     * reclamation n'etait plus en attente (transition refusee).
     */
    public function prendreEnCharge(int $reclamationId): bool
    {
        $requete = $this->pdo->prepare(
            "UPDATE reclamation SET statut = 'EN_COURS'
             WHERE id = :id AND statut = 'EN_ATTENTE'"
        );
        $requete->execute(['id' => $reclamationId]);

        return $requete->rowCount() === 1;
    }

    /**
     * Enregistre l'unique reponse (une reclamation recoit au plus une reponse) et
     * passe la reclamation a TRAITEE dans une meme transaction :
     * EN_COURS -> TRAITEE (EF-43, EF-45, RG-30).
     *
     * @throws RuntimeException si la reclamation n'est pas EN_COURS
     */
    public function repondre(int $reclamationId, int $administrateurId, string $contenu): int
    {
        $this->pdo->beginTransaction();

        try {
            $miseAJour = $this->pdo->prepare(
                "UPDATE reclamation SET statut = 'TRAITEE', date_traitement = NOW()
                 WHERE id = :id AND statut = 'EN_COURS'"
            );
            $miseAJour->execute(['id' => $reclamationId]);

            if ($miseAJour->rowCount() !== 1) {
                throw new RuntimeException('La réclamation n\'est pas « En cours ».');
            }

            $requete = $this->pdo->prepare(
                'INSERT INTO reponse_reclamation (reclamation_id, administrateur_id, contenu)
                 VALUES (:reclamation_id, :administrateur_id, :contenu)'
            );
            $requete->execute([
                'reclamation_id'    => $reclamationId,
                'administrateur_id' => $administrateurId,
                'contenu'           => $contenu,
            ]);

            $reponseId = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();

            return $reponseId;
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();

            throw new RuntimeException('Enregistrement de la réponse impossible.', 0, $exception);
        }
    }

    /**
     * Actions administratives tracees sur une reclamation (prise en charge, reponse).
     */
    public function journal(int $reclamationId): array
    {
        $requete = $this->pdo->prepare(
            "SELECT j.id, j.action, j.date_action, j.details, a.nom AS administrateur
             FROM journal_action j
             INNER JOIN administrateur a ON a.id = j.administrateur_id
             WHERE j.entite = 'reclamation' AND j.id_entite = :id_entite
             ORDER BY j.date_action ASC, j.id ASC"
        );
        $requete->execute(['id_entite' => (string) $reclamationId]);

        return $requete->fetchAll();
    }

    /**
     * Trace une action administrative dans JOURNAL_ACTION (ENF-12).
     */
    public function journaliser(int $administrateurId, string $action, int $reclamationId, string $details = ''): void
    {
        $requete = $this->pdo->prepare(
            "INSERT INTO journal_action (administrateur_id, action, entite, id_entite, resultat, details)
             VALUES (:administrateur_id, :action, 'reclamation', :id_entite, 'SUCCES', :details)"
        );
        $requete->execute([
            'administrateur_id' => $administrateurId,
            'action'            => $action,
            'id_entite'         => (string) $reclamationId,
            'details'           => $details,
        ]);
    }

    public function marquerReponseEnvoyee(int $reponseId): void
    {
        $requete = $this->pdo->prepare(
            'UPDATE reponse_reclamation SET envoye_par_email = 1 WHERE id = :id'
        );
        $requete->execute(['id' => $reponseId]);
    }
}
