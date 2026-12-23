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

    /**
     * Retourne le nombre de demandes pour chaque statut.
     */
    public function compterParStatut(): array
    {
        $requete = $this->pdo->query(
            'SELECT statut, COUNT(*) AS total
             FROM demande
             GROUP BY statut'
        );

        $resultats = [
            'EN_ATTENTE' => 0,
            'ACCEPTEE' => 0,
            'REFUSEE' => 0,
        ];

        foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $resultats[$ligne['statut']] = (int) $ligne['total'];
        }

        return $resultats;
    }

    /**
     * Retourne le nombre de demandes par type de document.
     */
    public function compterParTypeDocument(): array
    {
        $requete = $this->pdo->query(
            'SELECT
                t.id,
                t.libelle,
                COUNT(d.id) AS total
             FROM type_document t
             LEFT JOIN demande d
                ON d.type_document_id = t.id
             GROUP BY t.id, t.libelle
             ORDER BY total DESC, t.libelle ASC'
        );

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    // ------------------------------------------------------------------
    // Administration : traitement des demandes (E7)
    // ------------------------------------------------------------------

    /**
     * Liste paginee des demandes pour l'administration (EF-29), avec filtre
     * par statut et par type de document (EF-30, RG-20).
     *
     * @param array{statut?: ?string, type_document_id?: ?int} $filtres
     */
    public function listerPourAdmin(array $filtres, int $page = 1, int $parPage = 15): array
    {
        [$where, $parametres] = $this->conditionsListeAdmin($filtres);

        $parPage = max(1, $parPage);
        $page = max(1, $page);
        $offset = ($page - 1) * $parPage;

        $requete = $this->pdo->prepare(
            'SELECT d.id, d.numero_suivi, d.date_soumission, d.statut,
                    t.libelle AS type_document, t.code AS type_code,
                    e.nom, e.prenom, e.email
             FROM demande d
             INNER JOIN etudiant e ON e.id = d.etudiant_id
             INNER JOIN type_document t ON t.id = d.type_document_id'
            . $where
            . ' ORDER BY d.date_soumission DESC, d.id DESC'
            . ' LIMIT ' . $parPage . ' OFFSET ' . $offset
        );
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    /**
     * Nombre de demandes correspondant aux filtres de la liste admin.
     */
    public function compterPourAdmin(array $filtres): int
    {
        [$where, $parametres] = $this->conditionsListeAdmin($filtres);

        $requete = $this->pdo->prepare('SELECT COUNT(*) FROM demande d' . $where);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }

    private function conditionsListeAdmin(array $filtres): array
    {
        // La page « Demandes » ne montre que les demandes en attente :
        // une demande traitee (acceptee ou refusee) passe dans l'historique.
        $conditions = ["d.statut = 'EN_ATTENTE'"];
        $parametres = [];

        if (!empty($filtres['type_document_id'])) {
            $conditions[] = 'd.type_document_id = :type_document_id';
            $parametres['type_document_id'] = (int) $filtres['type_document_id'];
        }

        return [' WHERE ' . implode(' AND ', $conditions), $parametres];
    }

    /**
     * Fiche detaillee d'une demande : etudiant, type, administrateur qui a traite (EF-31).
     */
    public function trouverDetailPourAdmin(int $id): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT d.id, d.etudiant_id, d.numero_suivi, d.date_soumission, d.statut, d.motif_refus,
                    d.date_traitement, d.administrateur_id,
                    t.libelle AS type_document, t.code AS type_code,
                    e.nom, e.prenom, e.email, e.numero_apogee, e.cin, e.cne,
                    e.date_naissance, e.lieu_naissance, e.filiere, e.niveau,
                    a.nom AS administrateur_nom
             FROM demande d
             INNER JOIN etudiant e ON e.id = d.etudiant_id
             INNER JOIN type_document t ON t.id = d.type_document_id
             LEFT JOIN administrateur a ON a.id = d.administrateur_id
             WHERE d.id = :id
             LIMIT 1'
        );
        $requete->execute(['id' => $id]);

        $demande = $requete->fetch();

        return $demande ?: null;
    }

    /**
     * Champs complementaires saisis par l'etudiant (EF-06) pour la fiche detaillee.
     */
    public function informationsComplementaires(int $demandeId): array
    {
        $requete = $this->pdo->prepare(
            'SELECT libelle, valeur
             FROM information_complementaire
             WHERE demande_id = :demande_id
             ORDER BY id ASC'
        );
        $requete->execute(['demande_id' => $demandeId]);

        return $requete->fetchAll();
    }

    /**
     * Joint le document a envoyer a une demande (EF-32, entite DOCUMENT).
     * Une demande ne possede qu'un document : la nouvelle version remplace l'ancienne.
     */
    public function enregistrerDocument(
        int $demandeId,
        string $nomFichier,
        string $cheminStockage,
        string $typeMime,
        int $taille
    ): void {
        $requete = $this->pdo->prepare(
            'REPLACE INTO document (demande_id, nom_fichier, chemin_stockage, type_mime, taille)
             VALUES (:demande_id, :nom_fichier, :chemin_stockage, :type_mime, :taille)'
        );
        $requete->execute([
            'demande_id'      => $demandeId,
            'nom_fichier'     => $nomFichier,
            'chemin_stockage' => $cheminStockage,
            'type_mime'       => $typeMime,
            'taille'          => $taille,
        ]);
    }

    /**
     * Accepte une demande encore en attente (EF-33, EF-35, RG-22).
     * Retourne false si la demande a deja ete traitee (RG-15, verrouillage).
     */
    public function accepter(int $demandeId, int $administrateurId): bool
    {
        $requete = $this->pdo->prepare(
            "UPDATE demande
             SET statut = 'ACCEPTEE', administrateur_id = :administrateur_id,
                 date_traitement = NOW(), motif_refus = NULL
             WHERE id = :id AND statut = 'EN_ATTENTE'"
        );
        $requete->execute([
            'administrateur_id' => $administrateurId,
            'id'                => $demandeId,
        ]);

        return $requete->rowCount() === 1;
    }

    /**
     * Refuse une demande encore en attente avec un motif obligatoire
     * (EF-34, RG-23). Retourne false si la demande a deja ete traitee.
     */
    public function refuser(int $demandeId, int $administrateurId, string $motif): bool
    {
        $requete = $this->pdo->prepare(
            "UPDATE demande
             SET statut = 'REFUSEE', administrateur_id = :administrateur_id,
                 date_traitement = NOW(), motif_refus = :motif
             WHERE id = :id AND statut = 'EN_ATTENTE'"
        );
        $requete->execute([
            'administrateur_id' => $administrateurId,
            'motif'             => $motif,
            'id'                => $demandeId,
        ]);

        return $requete->rowCount() === 1;
    }

    /**
     * Trace une action sur une demande dans JOURNAL_ACTION (RG-16, ENF-12).
     */
    public function journaliser(
        int $administrateurId,
        string $action,
        int $demandeId,
        string $details = '',
        string $resultat = 'SUCCES'
    ): void {
        $requete = $this->pdo->prepare(
            "INSERT INTO journal_action (administrateur_id, action, entite, id_entite, resultat, details)
             VALUES (:administrateur_id, :action, 'demande', :id_entite, :resultat, :details)"
        );
        $requete->execute([
            'administrateur_id' => $administrateurId,
            'action'            => $action,
            'id_entite'         => (string) $demandeId,
            'resultat'          => $resultat,
            'details'           => $details,
        ]);
    }

    /**
     * Historique des actions enregistrees pour une demande.
     */
    public function actionsDemande(int $demandeId): array
    {
        $requete = $this->pdo->prepare(
            "SELECT j.action, j.resultat, j.details, j.date_action, a.nom AS administrateur
             FROM journal_action j
             INNER JOIN administrateur a ON a.id = j.administrateur_id
             WHERE j.entite = 'demande' AND j.id_entite = :id_entite
             ORDER BY j.date_action DESC, j.id DESC"
        );
        $requete->execute(['id_entite' => (string) $demandeId]);

        return $requete->fetchAll();
    }

    // ------------------------------------------------------------------
    // Administration : historique et recherche (E8)
    // ------------------------------------------------------------------

    /**
     * Demandes traitees (acceptees ou refusees) pour la page historique (EF-38, EF-39).
     * Recherche multicritere : numero de suivi, numero apogee, type, statut et dates (EF-40, RG-27).
     */
    public function listerHistorique(array $filtres, int $page = 1, int $parPage = 20): array
    {
        [$where, $parametres] = $this->conditionsHistorique($filtres);

        $parPage = max(1, $parPage);
        $page = max(1, $page);
        $offset = ($page - 1) * $parPage;

        $requete = $this->pdo->prepare(
            'SELECT d.id, d.numero_suivi, d.date_soumission, d.date_traitement, d.statut,
                    d.motif_refus, t.libelle AS type_document,
                    e.nom, e.prenom, e.email, e.numero_apogee
             FROM demande d
             INNER JOIN etudiant e ON e.id = d.etudiant_id
             INNER JOIN type_document t ON t.id = d.type_document_id'
            . $where
            . ' ORDER BY d.date_traitement DESC, d.id DESC'
            . ' LIMIT ' . $parPage . ' OFFSET ' . $offset
        );
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    public function compterHistorique(array $filtres): int
    {
        [$where, $parametres] = $this->conditionsHistorique($filtres);

        $requete = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM demande d
             INNER JOIN etudiant e ON e.id = d.etudiant_id
             INNER JOIN type_document t ON t.id = d.type_document_id'
            . $where
        );
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }

    private function conditionsHistorique(array $filtres): array
    {
        $conditions = ["d.statut IN ('ACCEPTEE', 'REFUSEE')"];
        $parametres = [];

        if (!empty($filtres['statut']) && in_array($filtres['statut'], ['ACCEPTEE', 'REFUSEE'], true)) {
            $conditions[] = 'd.statut = :statut';
            $parametres['statut'] = $filtres['statut'];
        }

        if (!empty($filtres['type_document_id'])) {
            $conditions[] = 'd.type_document_id = :type_document_id';
            $parametres['type_document_id'] = (int) $filtres['type_document_id'];
        }

        if (!empty($filtres['q'])) {
            $conditions[] = '(d.numero_suivi LIKE :recherche_suivi OR e.numero_apogee LIKE :recherche_apogee)';
            $parametres['recherche_suivi'] = '%' . $filtres['q'] . '%';
            $parametres['recherche_apogee'] = '%' . $filtres['q'] . '%';
        }

        if (!empty($filtres['date_debut'])) {
            $conditions[] = 'DATE(d.date_traitement) >= :date_debut';
            $parametres['date_debut'] = $filtres['date_debut'];
        }

        if (!empty($filtres['date_fin'])) {
            $conditions[] = 'DATE(d.date_traitement) <= :date_fin';
            $parametres['date_fin'] = $filtres['date_fin'];
        }

        return [' WHERE ' . implode(' AND ', $conditions), $parametres];
    }

}
