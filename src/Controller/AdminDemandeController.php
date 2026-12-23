<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\DemandeAdminService;
use App\Service\DocumentGeneratorService;

/**
 * Traitement des demandes par l'administration (E7 : EF-29 a EF-37).
 *
 * Acces reserve a un administrateur connecte ($_SESSION['admin']['id']).
 */
class AdminDemandeController
{
    private DemandeAdminService $service;
    private DocumentGeneratorService $generateur;

    public function __construct(
        ?DemandeAdminService $service = null,
        ?DocumentGeneratorService $generateur = null
    ) {
        $this->service = $service ?? new DemandeAdminService();
        $this->generateur = $generateur ?? new DocumentGeneratorService();
    }

    /**
     * Liste paginee des demandes en attente, filtre par type (EF-29, EF-30, RG-20).
     */
    public function liste(): void
    {
        $this->exigerAdmin();

        $resultat = $this->service->lister($_GET, (int) ($_GET['page'] ?? 1));

        admin_view('demandes/liste', [
            'pageTitle' => 'Demandes',
            'demandes'  => $resultat['demandes'],
            'total'     => $resultat['total'],
            'page'      => $resultat['page'],
            'pages'     => $resultat['pages'],
            'parPage'   => $resultat['parPage'],
            'filtres'   => $resultat['filtres'],
            'types'     => $this->service->typesDocuments(),
        ]);
    }

    /**
     * Fiche detaillee : etudiant, champs complementaires, document et suivi (EF-31).
     */
    public function detail(): void
    {
        $this->exigerAdmin();

        $id = (int) ($_GET['id'] ?? 0);
        $demande = $this->service->detail($id);

        if ($demande === null) {
            flash('warning', 'Demande introuvable.');
            redirect('/admin/demandes');
        }

        admin_view('demandes/detail', [
            'pageTitle'    => 'Demande ' . $demande['numero_suivi'],
            'demande'      => $demande,
            'informations' => $this->service->informations($id),
            'document'     => $this->service->document($id),
            'actions'      => $this->service->actions($id),
            'statuts'      => DemandeAdminService::STATUTS,
        ]);

        oublier_old();
    }

    /**
     * Generation du document a envoyer (EF-32) : attestation, releve de notes
     * ou convention de stage, construit a partir du dossier de l'etudiant.
     */
    public function generer(): void
    {
        $admin = $this->exigerAdmin();
        $id = (int) ($_POST['id'] ?? 0);

        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Votre session a expiré, merci de réessayer.');
            redirect($this->urlDetail($id));
        }

        $resultat = $this->generateur->generer($id, (int) $admin['id']);

        if ($resultat['ok']) {
            flash('success', 'Document généré. Vous pouvez le consulter avant validation.');
        } else {
            flash('danger', $resultat['erreur'] ?? 'Génération impossible.');
        }

        redirect($this->urlDetail($id));
    }

    /**
     * Consultation du document joint, avant ou apres validation (EF-32).
     */
    public function document(): void
    {
        $this->exigerAdmin();

        $id = (int) ($_GET['id'] ?? 0);
        $document = $this->service->document($id);

        if ($document === null) {
            flash('warning', 'Aucun document disponible pour cette demande.');
            redirect($this->urlDetail($id));
        }

        $nom = str_replace(["\r", "\n", '"'], '', $document['nom_fichier']);

        header('Content-Type: ' . ($document['type_mime'] ?: 'application/octet-stream'));
        header('Content-Length: ' . (string) filesize($document['chemin_absolu']));
        header('Content-Disposition: inline; filename="' . $nom . '"');
        header('X-Content-Type-Options: nosniff');

        readfile($document['chemin_absolu']);
        exit;
    }

    /**
     * Acceptation : statut ACCEPTEE, date de traitement, administrateur (EF-33, EF-35).
     */
    public function accepter(): void
    {
        $admin = $this->exigerAdmin();
        $id = (int) ($_POST['id'] ?? 0);

        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Votre session a expiré, merci de réessayer.');
            redirect($this->urlDetail($id));
        }

        $resultat = $this->service->accepter($id, (int) $admin['id']);

        if (!$resultat['ok']) {
            flash('warning', $resultat['erreur'] ?? 'Action impossible.');
        } elseif ($resultat['email_envoye']) {
            flash('success', 'Demande acceptée et email envoyé à l\'étudiant.');
        } else {
            flash('warning', 'Demande acceptée, mais l\'email n\'a pas pu être envoyé (erreur journalisée).');
        }

        redirect('/admin/demandes');
    }

    /**
     * Refus avec motif obligatoire (EF-34, RG-23).
     */
    public function refuser(): void
    {
        $admin = $this->exigerAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        $motif = (string) ($_POST['motif'] ?? '');

        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Votre session a expiré, merci de réessayer.');
            redirect($this->urlDetail($id));
        }

        $erreurs = $this->service->validerMotif($motif);

        if ($erreurs !== []) {
            garder_old(['motif' => $motif]);

            foreach ($erreurs as $erreur) {
                flash('danger', $erreur);
            }

            redirect($this->urlDetail($id));
        }

        $resultat = $this->service->refuser($id, (int) $admin['id'], $motif);

        if (!$resultat['ok']) {
            flash('warning', $resultat['erreur'] ?? 'Action impossible.');
        } elseif ($resultat['email_envoye']) {
            flash('success', 'Demande refusée et email envoyé à l\'étudiant.');
        } else {
            flash('warning', 'Demande refusée, mais l\'email n\'a pas pu être envoyé (erreur journalisée).');
        }

        redirect('/admin/demandes');
    }

    /**
     * @return array l'administrateur connecte
     */
    private function exigerAdmin(): array
    {
        $admin = $_SESSION['admin'] ?? null;

        if (!is_array($admin) || empty($admin['id'])) {
            flash('warning', 'Veuillez vous connecter pour accéder à l\'administration.');
            redirect('/admin/login');
        }

        return $admin;
    }

    private function urlDetail(int $id): string
    {
        return '/admin/demandes/detail?id=' . $id;
    }
}
