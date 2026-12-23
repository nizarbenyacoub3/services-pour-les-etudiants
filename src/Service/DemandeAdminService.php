<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\DemandeRepository;
use App\Repository\TypeDocumentRepository;

/**
 * Traitement administratif des demandes (E7) et historique/recherche (E8).
 *
 * Regles principales :
 *  - une demande est traitee une seule fois : accepter/refuser/generer ne
 *    fonctionnent que tant que le statut est EN_ATTENTE (RG-15, RG-26) ;
 *  - chaque decision est tracee dans JOURNAL_ACTION (RG-16, ENF-12) ;
 *  - les emails d'acceptation/refus sont envoyes via NotificationService, un
 *    echec d'envoi n'annule pas la decision (ENF-08).
 */
class DemandeAdminService
{
    public const STATUTS = [
        'EN_ATTENTE' => 'En attente',
        'ACCEPTEE'   => 'Acceptée',
        'REFUSEE'    => 'Refusée',
    ];

    public const PAR_PAGE = 15;
    public const HISTORIQUE_PAR_PAGE = 20;

    private const MOTIF_MAX = 1000;

    private DemandeRepository $demandes;
    private TypeDocumentRepository $types;
    private NotificationService $notifications;
    private string $racineProjet;

    public function __construct(
        ?DemandeRepository $demandes = null,
        ?TypeDocumentRepository $types = null,
        ?NotificationService $notifications = null
    ) {
        $this->demandes = $demandes ?? new DemandeRepository();
        $this->types = $types ?? new TypeDocumentRepository();
        $this->notifications = $notifications ?? new NotificationService();
        $this->racineProjet = dirname(__DIR__, 2);
    }

    public function typesDocuments(): array
    {
        return $this->types->actifs();
    }

    /**
     * Liste paginee des demandes en attente pour l'administration (EF-29, EF-30).
     * Les demandes traitees (acceptees ou refusees) sont dans l'historique.
     */
    public function lister(array $filtres, int $page): array
    {
        $filtres = $this->normaliserFiltresListe($filtres);
        $total = $this->demandes->compterPourAdmin($filtres);
        $parPage = self::PAR_PAGE;
        $pages = max(1, (int) ceil($total / $parPage));
        $page = min(max(1, $page), $pages);

        return [
            'demandes' => $this->demandes->listerPourAdmin($filtres, $page, $parPage),
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'parPage'  => $parPage,
            'filtres'  => $filtres,
        ];
    }

    public function detail(int $id): ?array
    {
        return $this->demandes->trouverDetailPourAdmin($id);
    }

    public function informations(int $id): array
    {
        return $this->demandes->informationsComplementaires($id);
    }

    public function actions(int $id): array
    {
        return $this->demandes->actionsDemande($id);
    }

    /**
     * Document joint, avec son chemin absolu valide (ou null).
     */
    public function document(int $demandeId): ?array
    {
        $document = $this->demandes->documentDeLaDemande($demandeId);

        if ($document === null) {
            return null;
        }

        $chemin = $this->cheminAbsolu($document['chemin_stockage']);

        if ($chemin === null) {
            return null;
        }

        $document['chemin_absolu'] = $chemin;

        return $document;
    }

    /**
     * @return string[] erreurs
     */
    public function validerMotif(string $motif): array
    {
        $motif = trim($motif);

        if ($motif === '') {
            return ['Le motif de refus est obligatoire.'];
        }

        if (mb_strlen($motif) > self::MOTIF_MAX) {
            return ['Le motif ne doit pas dépasser ' . self::MOTIF_MAX . ' caractères.'];
        }

        return [];
    }

    /**
     * @return array{ok: bool, email_envoye: bool, erreur: ?string}
     */
    public function accepter(int $demandeId, int $administrateurId): array
    {
        if (!$this->demandes->accepter($demandeId, $administrateurId)) {
            return ['ok' => false, 'email_envoye' => false, 'erreur' => 'Cette demande a déjà été traitée.'];
        }

        $this->demandes->journaliser(
            $administrateurId,
            'ACCEPTATION_DEMANDE',
            $demandeId,
            'Demande acceptée.'
        );

        $email = $this->notifications->acceptation($demandeId);

        return ['ok' => true, 'email_envoye' => $email, 'erreur' => null];
    }

    /**
     * @return array{ok: bool, email_envoye: bool, erreur: ?string}
     */
    public function refuser(int $demandeId, int $administrateurId, string $motif): array
    {
        $motif = trim($motif);

        if (!$this->demandes->refuser($demandeId, $administrateurId, $motif)) {
            return ['ok' => false, 'email_envoye' => false, 'erreur' => 'Cette demande a déjà été traitée.'];
        }

        $this->demandes->journaliser(
            $administrateurId,
            'REFUS_DEMANDE',
            $demandeId,
            'Motif : ' . $motif
        );

        $email = $this->notifications->refus($demandeId);

        return ['ok' => true, 'email_envoye' => $email, 'erreur' => null];
    }

    /**
     * Historique des demandes traitees avec recherche multicritere (E8).
     */
    public function historique(array $filtres, int $page): array
    {
        $filtres = $this->normaliserFiltresHistorique($filtres);
        $total = $this->demandes->compterHistorique($filtres);
        $parPage = self::HISTORIQUE_PAR_PAGE;
        $pages = max(1, (int) ceil($total / $parPage));
        $page = min(max(1, $page), $pages);

        return [
            'demandes' => $this->demandes->listerHistorique($filtres, $page, $parPage),
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'parPage'  => $parPage,
            'filtres'  => $filtres,
        ];
    }

    private function normaliserFiltresListe(array $filtres): array
    {
        $type = (int) ($filtres['type_document_id'] ?? 0);

        return [
            'type_document_id' => $type > 0 ? $type : null,
        ];
    }

    private function normaliserFiltresHistorique(array $filtres): array
    {
        $statut = (string) ($filtres['statut'] ?? '');

        if (!in_array($statut, ['ACCEPTEE', 'REFUSEE'], true)) {
            $statut = '';
        }

        $type = (int) ($filtres['type_document_id'] ?? 0);
        $q = trim((string) ($filtres['q'] ?? ''));

        return [
            'statut'           => $statut,
            'type_document_id' => $type > 0 ? $type : null,
            'q'                => mb_substr($q, 0, 100),
            'date_debut'       => $this->dateValide((string) ($filtres['date_debut'] ?? '')),
            'date_fin'         => $this->dateValide((string) ($filtres['date_fin'] ?? '')),
        ];
    }

    private function dateValide(string $date): string
    {
        $date = trim($date);

        if ($date === '') {
            return '';
        }

        $valide = \DateTime::createFromFormat('Y-m-d', $date);

        return ($valide !== false && $valide->format('Y-m-d') === $date) ? $date : '';
    }

    /**
     * Resout le chemin d'un document en restant confine dans uploads/.
     */
    private function cheminAbsolu(string $cheminStockage): ?string
    {
        $cheminStockage = trim($cheminStockage);

        if ($cheminStockage === '') {
            return null;
        }

        $chemin = is_file($cheminStockage)
            ? $cheminStockage
            : $this->racineProjet . '/' . ltrim(str_replace('\\', '/', $cheminStockage), '/');

        $reel = realpath($chemin);
        $base = realpath($this->racineProjet . '/uploads');

        if ($reel === false || !is_file($reel) || $base === false) {
            return null;
        }

        return strpos($reel, $base) === 0 ? $reel : null;
    }
}
