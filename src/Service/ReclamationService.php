<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\DemandeRepository;
use App\Repository\EtudiantRepository;
use App\Repository\NotificationRepository;
use App\Repository\ReclamationRepository;
use RuntimeException;

/**
 * Logique metier des reclamations : depot par l'etudiant (E4) et traitement
 * par l'administration (E9). Cycle de vie : EN_ATTENTE -> EN_COURS -> TRAITEE (RG-31).
 */
class ReclamationService
{
    public const MOTIFS = [
        'RETARD'             => 'Retard de traitement',
        'CONTESTATION_REFUS' => 'Contestation d\'un refus',
        'PROBLEME_TECHNIQUE' => 'Problème technique',
        'AUTRE'              => 'Autre',
    ];

    public const STATUTS = [
        'EN_ATTENTE' => 'En attente',
        'EN_COURS'   => 'En cours',
        'TRAITEE'    => 'Traitée',
    ];

    private const DESCRIPTION_MIN = 10;
    private const DESCRIPTION_MAX = 2000;
    private const REPONSE_MAX = 5000;

    private ReclamationRepository $reclamations;
    private EtudiantRepository $etudiants;
    private DemandeRepository $demandes;
    private ?NotificationService $notifications;
    private ?NotificationRepository $notificationsRepo;

    public function __construct(
        ?ReclamationRepository $reclamations = null,
        ?EtudiantRepository $etudiants = null,
        ?DemandeRepository $demandes = null,
        ?NotificationService $notifications = null,
        ?NotificationRepository $notificationsRepo = null
    ) {
        $this->reclamations = $reclamations ?? new ReclamationRepository();
        $this->etudiants = $etudiants ?? new EtudiantRepository();
        $this->demandes = $demandes ?? new DemandeRepository();
        $this->notifications = $notifications;
        $this->notificationsRepo = $notificationsRepo;
    }

    /**
     * Controle du formulaire de reclamation (EF-19, EF-20).
     *
     * @return array{erreurs: array, donnees: array}
     */
    public function validerDepot(array $saisie): array
    {
        $erreurs = [];

        $email = strtolower(trim((string) ($saisie['email'] ?? '')));
        $numero = strtoupper(trim((string) ($saisie['numero_suivi'] ?? '')));
        $motif = (string) ($saisie['motif'] ?? '');
        $description = trim((string) ($saisie['description'] ?? ''));

        if ($email === '') {
            $erreurs[] = 'Veuillez saisir votre adresse email universitaire.';
        } elseif (!preg_match('/^[a-z0-9._%+\-]+@etu\.uae\.ac\.ma$/', $email)) {
            $erreurs[] = 'Adresse email invalide : utilisez votre adresse @etu.uae.ac.ma.';
        }

        if ($numero !== '' && !preg_match('/^DEM-[0-9]{8}-[0-9]{5}$/', $numero)) {
            $erreurs[] = 'Le numéro de suivi doit être au format DEM-AAAAMMJJ-NNNNN (ou laissé vide).';
        }

        if (!array_key_exists($motif, self::MOTIFS)) {
            $erreurs[] = 'Veuillez choisir un motif.';
        }

        $longueur = mb_strlen($description);

        if ($longueur < self::DESCRIPTION_MIN) {
            $erreurs[] = 'La description doit contenir au moins ' . self::DESCRIPTION_MIN . ' caractères.';
        } elseif ($longueur > self::DESCRIPTION_MAX) {
            $erreurs[] = 'La description ne doit pas dépasser ' . self::DESCRIPTION_MAX . ' caractères.';
        }

        return [
            'erreurs' => $erreurs,
            'donnees' => [
                'email'        => $email,
                'numero_suivi' => $numero,
                'motif'        => $motif,
                'description'  => $description,
            ],
        ];
    }

    /**
     * Enregistre la reclamation et retourne sa reference, ou null si l'email ne
     * correspond a aucun etudiant inscrit (EF-21, EF-22).
     *
     * Si le numero de suivi correspond a une demande de cet etudiant, la reclamation
     * y est rattachee (RG-29) ; sinon elle est tout de meme enregistree sans demande
     * (scenario 4, alternative).
     */
    public function deposer(array $donnees): ?string
    {
        $etudiant = $this->etudiants->trouverParEmail($donnees['email']);

        if ($etudiant === null) {
            return null;
        }

        $demandeId = null;

        if ($donnees['numero_suivi'] !== '') {
            $demande = $this->demandes->trouverPourSuivi($donnees['numero_suivi'], $donnees['email']);
            $demandeId = $demande !== null ? (int) $demande['id'] : null;
        }

        $reference = $this->genererReference();

        $this->reclamations->creer([
            'etudiant_id' => (int) $etudiant['id'],
            'demande_id'  => $demandeId,
            'reference'   => $reference,
            'motif'       => $donnees['motif'],
            'description' => $donnees['description'],
        ]);

        return $reference;
    }

    /**
     * Reference unique et non sequentielle : REC-AAAAMMJJ-NNNNN.
     */
    public function genererReference(): string
    {
        for ($tentative = 0; $tentative < 10; $tentative++) {
            $reference = 'REC-' . date('Ymd') . '-' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);

            if (!$this->reclamations->referenceExiste($reference)) {
                return $reference;
            }
        }

        throw new RuntimeException('Impossible de générer une référence unique.');
    }

    // ------------------------------------------------------------------
    // Administration (E9)
    // ------------------------------------------------------------------

    public function lister(?string $statut): array
    {
        if ($statut !== null && !array_key_exists($statut, self::STATUTS)) {
            $statut = null;
        }

        return $this->reclamations->lister($statut);
    }

    public function compterParStatut(): array
    {
        return $this->reclamations->compterParStatut();
    }

    public function detail(int $id): ?array
    {
        return $this->reclamations->trouverParId($id);
    }

    public function reponses(int $id): array
    {
        return $this->reclamations->reponses($id);
    }

    /**
     * Historique complet des echanges d'une reclamation, du plus ancien au plus
     * recent (E9-4, EF-45) : depot par l'etudiant, actions de l'administration,
     * reponse et emails envoyes (ou en echec).
     *
     * @return array<int, array{date: string, type: string, titre: string, auteur: string, contenu: ?string, etat: ?string}>
     */
    public function historique(array $reclamation): array
    {
        $id = (int) $reclamation['id'];
        $evenements = [];

        $evenements[] = [
            'date'    => $reclamation['date_depot'],
            'type'    => 'depot',
            'titre'   => 'Réclamation déposée',
            'auteur'  => trim($reclamation['prenom'] . ' ' . $reclamation['nom']),
            'contenu' => $reclamation['description'],
            'etat'    => null,
        ];

        foreach ($this->reclamations->journal($id) as $action) {
            if ($action['action'] === 'REPONSE_RECLAMATION') {
                continue; // la reponse elle-meme est affichee avec son contenu ci-dessous
            }

            $evenements[] = [
                'date'    => $action['date_action'],
                'type'    => 'action',
                'titre'   => $action['action'] === 'PRISE_EN_CHARGE_RECLAMATION'
                    ? 'Prise en charge (statut « En cours »)'
                    : $action['action'],
                'auteur'  => $action['administrateur'],
                'contenu' => $action['details'] ?: null,
                'etat'    => null,
            ];
        }

        foreach ($this->reclamations->reponses($id) as $reponse) {
            $evenements[] = [
                'date'    => $reponse['date_reponse'],
                'type'    => 'reponse',
                'titre'   => 'Réponse de l\'administration (statut « Traitée »)',
                'auteur'  => $reponse['administrateur'],
                'contenu' => $reponse['contenu'],
                'etat'    => null,
            ];
        }

        $notifications = $this->notificationsRepo ?? new NotificationRepository();

        foreach ($notifications->pourReclamation($id) as $notification) {
            $evenements[] = [
                'date'    => $notification['date_envoi'],
                'type'    => 'email',
                'titre'   => 'Email à l\'étudiant : ' . $notification['sujet'],
                'auteur'  => 'Système',
                'contenu' => $notification['statut_envoi'] === 'ECHEC' ? $notification['message_erreur'] : null,
                'etat'    => $notification['statut_envoi'],
            ];
        }

        // Tri chronologique stable (a date egale, l'ordre ci-dessus est conserve).
        $ordre = array_keys($evenements);
        array_multisort(array_column($evenements, 'date'), SORT_ASC, $ordre, SORT_ASC, $evenements);

        return $evenements;
    }

    /**
     * EN_ATTENTE -> EN_COURS (EF-44).
     */
    public function prendreEnCharge(int $id, int $administrateurId): bool
    {
        if (!$this->reclamations->prendreEnCharge($id)) {
            return false;
        }

        $this->reclamations->journaliser($administrateurId, 'PRISE_EN_CHARGE_RECLAMATION', $id);

        return true;
    }

    /**
     * Valide le texte de la reponse.
     *
     * @return string[] erreurs
     */
    public function validerReponse(string $contenu): array
    {
        $contenu = trim($contenu);

        if ($contenu === '') {
            return ['La réponse ne peut pas être vide.'];
        }

        if (mb_strlen($contenu) > self::REPONSE_MAX) {
            return ['La réponse ne doit pas dépasser ' . self::REPONSE_MAX . ' caractères.'];
        }

        return [];
    }

    /**
     * Enregistre la reponse, passe la reclamation a TRAITEE puis envoie l'email
     * (EF-43, EF-45, RG-30). Un echec d'email n'annule pas la reponse (ENF-08).
     *
     * @return array{email_envoye: bool}
     *
     * @throws RuntimeException si la reclamation n'est pas EN_COURS
     */
    public function repondre(int $id, int $administrateurId, string $contenu): array
    {
        $contenu = trim($contenu);
        $reponseId = $this->reclamations->repondre($id, $administrateurId, $contenu);

        $this->reclamations->journaliser($administrateurId, 'REPONSE_RECLAMATION', $id);

        $notifications = $this->notifications ?? new NotificationService();
        $envoye = $notifications->reponseReclamation($id, $reponseId, $contenu);

        return ['email_envoye' => $envoye];
    }
}
