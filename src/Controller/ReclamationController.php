<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\ReclamationService;

/**
 * Depot public d'une reclamation (E4 : EF-18 a EF-22).
 */
class ReclamationController
{
    private ReclamationService $service;

    public function __construct(?ReclamationService $service = null)
    {
        $this->service = $service ?? new ReclamationService();
    }

    public function formulaire(): void
    {
        view('reclamation/formulaire', [
            'pageTitle' => 'Réclamation',
            'motifs'    => ReclamationService::MOTIFS,
        ]);

        oublier_old();
    }

    public function enregistrer(): void
    {
        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Votre session a expiré, merci de réessayer.');
            redirect('/reclamation');
        }

        $validation = $this->service->validerDepot($_POST);

        if ($validation['erreurs'] !== []) {
            garder_old($validation['donnees']);

            foreach ($validation['erreurs'] as $erreur) {
                flash('danger', $erreur);
            }

            redirect('/reclamation');
        }

        try {
            $reference = $this->service->deposer($validation['donnees']);
        } catch (\Throwable $exception) {
            error_log('[reclamation] ' . $exception->getMessage());
            garder_old($validation['donnees']);
            flash('danger', 'Une erreur est survenue lors de l\'enregistrement. Merci de réessayer.');
            redirect('/reclamation');
        }

        if ($reference === null) {
            garder_old($validation['donnees']);
            flash('danger', 'Cette adresse email ne correspond à aucun étudiant inscrit.');
            redirect('/reclamation');
        }

        $_SESSION['reclamation_reference'] = $reference;

        redirect('/reclamation/succes');
    }

    public function succes(): void
    {
        $reference = $_SESSION['reclamation_reference'] ?? null;

        if ($reference === null) {
            redirect('/reclamation');
        }

        unset($_SESSION['reclamation_reference']);

        view('reclamation/succes', [
            'pageTitle' => 'Réclamation enregistrée',
            'reference' => $reference,
        ]);
    }
}
