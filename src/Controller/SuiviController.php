<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\SuiviService;

/**
 * Suivi public d'une demande, sans compte (E4 : EF-13 a EF-16).
 */
class SuiviController
{
    private SuiviService $service;

    public function __construct(?SuiviService $service = null)
    {
        $this->service = $service ?? new SuiviService();
    }

    /**
     * Formulaire de suivi, et resultat de la derniere recherche s'il y en a un.
     */
    public function formulaire(): void
    {
        $resultat = $_SESSION['suivi_resultat'] ?? null;
        unset($_SESSION['suivi_resultat']);

        // Lien recu par email : /suivi?numero=DEM-... pre-remplit le numero (E10-2).
        $numeroLien = strtoupper(trim((string) ($_GET['numero'] ?? '')));

        if (!preg_match('/^DEM-[0-9]{8}-[0-9]{5}$/', $numeroLien)) {
            $numeroLien = '';
        }

        view('suivi/index', [
            'pageTitle'  => 'Suivi de demande',
            'resultat'   => $resultat,
            'numeroLien' => $numeroLien,
        ]);

        oublier_old();
    }

    /**
     * Recherche par numero de suivi + email (EF-14, EF-15).
     */
    public function rechercher(): void
    {
        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Votre session a expiré, merci de réessayer.');
            redirect('/suivi');
        }

        $validation = $this->service->valider($_POST);
        garder_old($validation['donnees']);

        if ($validation['erreurs'] !== []) {
            foreach ($validation['erreurs'] as $erreur) {
                flash('danger', $erreur);
            }

            redirect('/suivi');
        }

        $donnees = $validation['donnees'];
        $resultat = $this->service->rechercher($donnees['numero_suivi'], $donnees['email']);

        if ($resultat === null) {
            // Meme message pour un numero inexistant et un email qui ne correspond pas (RG-12).
            flash('danger', 'Aucune demande ne correspond à ces informations.');
            redirect('/suivi');
        }

        $_SESSION['suivi_resultat'] = $resultat;

        redirect('/suivi');
    }
}
