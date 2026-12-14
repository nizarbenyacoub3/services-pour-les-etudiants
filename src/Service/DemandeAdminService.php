<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\DemandeRepository;
use App\Repository\TypeDocumentRepository;

/**
 * Traitement administratif des demandes (E7) et historique/recherche (E8).
 *
 * Regles principales :
 *  - une demande est traitee une seule fois : accepter/refuser/televerser ne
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
    private const UPLOAD_MAX = 10485760; // 10 Mo

    private const UPLOAD_EXTENSIONS = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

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
     * Liste paginee avec filtres statut/type (EF-29, EF-30).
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
     * Joint (ou remplace) le document d'une demande en attente (EF-32).
     *
     * @param array $fichier une entree de $_FILES
     *
     * @return array{ok: bool, erreur: ?string}
     */
    public function televerser(int $demandeId, int $administrateurId, array $fichier): array
    {
        $demande = $this->demandes->trouverDetailPourAdmin($demandeId);

        if ($demande === null) {
            return ['ok' => false, 'erreur' => 'Demande introuvable.'];
        }

        if ($demande['statut'] !== 'EN_ATTENTE') {
            return ['ok' => false, 'erreur' => 'Une demande traitée ne peut plus recevoir de document.'];
        }

        $erreur = (int) ($fichier['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($erreur === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'erreur' => 'Veuillez sélectionner un fichier.'];
        }

        if ($erreur !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'erreur' => $this->messageErreurUpload($erreur)];
        }

        $taille = (int) ($fichier['size'] ?? 0);

        if ($taille <= 0) {
            return ['ok' => false, 'erreur' => 'Le fichier est vide.'];
        }

        if ($taille > self::UPLOAD_MAX) {
            return ['ok' => false, 'erreur' => 'Le fichier ne doit pas dépasser 10 Mo.'];
        }

        $nomOriginal = (string) ($fichier['name'] ?? '');
        $extension = strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION));

        if (!isset(self::UPLOAD_EXTENSIONS[$extension])) {
            return ['ok' => false, 'erreur' => 'Formats acceptés : PDF, JPG, PNG, DOCX.'];
        }

        $temporaire = (string) ($fichier['tmp_name'] ?? '');

        if ($temporaire === '' || !is_uploaded_file($temporaire)) {
            return ['ok' => false, 'erreur' => 'Téléversement invalide.'];
        }

        $mime = $this->verifierTypeMime($temporaire, $extension);

        if ($mime === null) {
            return ['ok' => false, 'erreur' => 'Le contenu du fichier ne correspond pas à son extension.'];
        }

        $dossier = $this->racineProjet . '/uploads/demandes/' . $demandeId;

        if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
            return ['ok' => false, 'erreur' => 'Impossible de préparer le dossier de stockage.'];
        }

        $nomStocke = bin2hex(random_bytes(10)) . '.' . $extension;
        $destination = $dossier . '/' . $nomStocke;

        if (!move_uploaded_file($temporaire, $destination)) {
            return ['ok' => false, 'erreur' => 'Impossible d\'enregistrer le fichier.'];
        }

        $ancien = $this->demandes->documentDeLaDemande($demandeId);
        $nomAffiche = $this->nomAffichage($nomOriginal);
        $cheminRelatif = 'uploads/demandes/' . $demandeId . '/' . $nomStocke;

        try {
            $this->demandes->enregistrerDocument($demandeId, $nomAffiche, $cheminRelatif, $mime, $taille);
            $this->demandes->journaliser(
                $administrateurId,
                'TELEVERSEMENT_DOCUMENT',
                $demandeId,
                'Fichier : ' . $nomAffiche
            );
        } catch (\Throwable $exception) {
            @unlink($destination);
            error_log('[demande] ' . $exception->getMessage());

            return ['ok' => false, 'erreur' => 'Le document n\'a pas pu être enregistré.'];
        }

        if ($ancien !== null && ($ancien['chemin_stockage'] ?? '') !== $cheminRelatif) {
            $ancienChemin = $this->cheminAbsolu($ancien['chemin_stockage']);

            if ($ancienChemin !== null) {
                @unlink($ancienChemin);
            }
        }

        return ['ok' => true, 'erreur' => null];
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
        $statut = isset($filtres['statut']) && is_string($filtres['statut']) ? $filtres['statut'] : '';

        if (!array_key_exists($statut, self::STATUTS)) {
            $statut = '';
        }

        $type = (int) ($filtres['type_document_id'] ?? 0);

        return [
            'statut'           => $statut,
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

    private function verifierTypeMime(string $chemin, string $extension): ?string
    {
        $attendu = self::UPLOAD_EXTENSIONS[$extension];

        if (!class_exists(\finfo::class)) {
            return $attendu;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($chemin) ?: '';

        if ($mime === '') {
            return $attendu;
        }

        $acceptes = [$attendu];

        if ($extension === 'docx') {
            $acceptes[] = 'application/zip';
            $acceptes[] = 'application/octet-stream';
        }

        if ($extension === 'jpg' || $extension === 'jpeg') {
            $acceptes[] = 'image/jpg';
        }

        return in_array($mime, $acceptes, true) ? $attendu : null;
    }

    private function messageErreurUpload(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Le fichier est trop volumineux.',
            UPLOAD_ERR_PARTIAL                       => 'Le téléversement est incomplet.',
            UPLOAD_ERR_NO_TMP_DIR                    => 'Dossier temporaire manquant.',
            UPLOAD_ERR_CANT_WRITE                    => 'Écriture du fichier impossible.',
            UPLOAD_ERR_EXTENSION                     => 'Téléversement bloqué par une extension PHP.',
            default                                  => 'Erreur pendant le téléversement.',
        };
    }

    private function nomAffichage(string $nom): string
    {
        $nom = basename(str_replace('\\', '/', $nom));
        $nom = preg_replace('/[^A-Za-z0-9._ \-]/u', '_', $nom) ?? 'document';
        $nom = trim($nom);

        return mb_substr($nom === '' ? 'document' : $nom, 0, 200);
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
