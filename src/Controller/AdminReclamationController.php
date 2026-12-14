<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\ReclamationService;

/**
 * Traitement des reclamations par l'administration (E9 : EF-41 a EF-45).
 *
 * Acces reserve a un administrateur connecte : la connexion (E5) doit placer
 * l'administrateur en session sous $_SESSION['admin'] = ['id' => ..., 'nom' => ...].
 */
class AdminReclamationController
{
    private ReclamationService $service;

    public function __construct(?ReclamationService $service = null)
    {
        $this->service = $service ?? new ReclamationService();
    }

    /**
     * Liste avec filtre par statut (EF-41).
     */
    public function liste(): void
    {
        $this->exigerAdmin();

        $statut = isset($_GET['statut']) && $_GET['statut'] !== '' ? (string) $_GET['statut'] : null;

        if ($statut !== null && !array_key_exists($statut, ReclamationService::STATUTS)) {
            $statut = null;
        }

        admin_view('reclamations/liste', [
            'pageTitle'    => 'Réclamations',
            'reclamations' => $this->service->lister($statut),
            'totaux'       => $this->service->compterParStatut(),
            'statutFiltre' => $statut,
            'statuts'      => ReclamationService::STATUTS,
            'motifs'       => ReclamationService::MOTIFS,
        ]);
    }

    /**
     * Detail : description, dossier associe et reponse (EF-42, EF-45).
     */
    public function detail(): void
    {
        $this->exigerAdmin();

        $id = (int) ($_GET['id'] ?? 0);
        $reclamation = $this->service->detail($id);

        if ($reclamation === null) {
            flash('warning', 'Réclamation introuvable.');
            redirect('/admin/reclamations');
        }

        admin_view('reclamations/detail', [
            'pageTitle'   => 'Réclamation ' . $reclamation['reference'],
            'reclamation' => $reclamation,
            'reponses'    => $this->service->reponses($id),
            'historique'  => $this->service->historique($reclamation),
            'statuts'     => ReclamationService::STATUTS,
            'motifs'      => ReclamationService::MOTIFS,
        ]);

        oublier_old();
    }

    /**
     * EN_ATTENTE -> EN_COURS (EF-44).
     */
    public function prendreEnCharge(): void
    {
        $admin = $this->exigerAdmin();
        $id = (int) ($_POST['id'] ?? 0);

        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Votre session a expiré, merci de réessayer.');
            redirect($this->urlDetail($id));
        }

        if ($this->service->prendreEnCharge($id, (int) $admin['id'])) {
            flash('success', 'Réclamation prise en charge : statut « En cours ».');
        } else {
            flash('warning', 'Cette réclamation n\'est plus en attente.');
        }

        redirect($this->urlDetail($id));
    }

    /**
     * Reponse + passage a TRAITEE + email (EF-43, RG-30).
     */
    public function repondre(): void
    {
        $admin = $this->exigerAdmin();
        $id = (int) ($_POST['id'] ?? 0);
        $contenu = (string) ($_POST['contenu'] ?? '');

        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Votre session a expiré, merci de réessayer.');
            redirect($this->urlDetail($id));
        }

        $erreurs = $this->service->validerReponse($contenu);

        if ($erreurs !== []) {
            garder_old(['contenu' => $contenu]);

            foreach ($erreurs as $erreur) {
                flash('danger', $erreur);
            }

            redirect($this->urlDetail($id));
        }

        try {
            $resultat = $this->service->repondre($id, (int) $admin['id'], $contenu);
        } catch (\Throwable $exception) {
            error_log('[reclamation] ' . $exception->getMessage());
            garder_old(['contenu' => $contenu]);
            flash('danger', 'La réponse n\'a pas pu être enregistrée : la réclamation doit être « En cours ».');
            redirect($this->urlDetail($id));
        }

        if ($resultat['email_envoye']) {
            flash('success', 'Réponse enregistrée et envoyée par email. La réclamation est traitée.');
        } else {
            // La reponse reste enregistree meme si l'email echoue (ENF-08).
            flash('warning', 'Réponse enregistrée, mais l\'email n\'a pas pu être envoyé (erreur journalisée).');
        }

        redirect($this->urlDetail($id));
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
        return '/admin/reclamations/detail?id=' . $id;
    }
}
