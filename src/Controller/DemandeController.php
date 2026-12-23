<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\DemandeService;

/**
 * Parcours public de demande de document (EF-01 a EF-11).
 *
 * Le formulaire d'identification, le choix du type de document et les champs
 * complementaires sont regroupes sur une seule page (/demande).
 */
class DemandeController
{
    private DemandeService $service;

    public function __construct(?DemandeService $service = null)
    {
        $this->service = $service ?? new DemandeService();
    }

    /**
     * Formulaire unique : identification + type de document + champs complementaires.
     */
    public function formulaire(): void
    {
        $types = $this->service->typesDocuments();
        $champsParType = [];

        foreach ($types as $type) {
            $champsParType[$type['code']] = $this->service->champsPourType($type['code']);
        }

        view('demande/formulaire', [
            'pageTitle'     => 'Demande de document',
            'types'         => $types,
            'champsParType' => $champsParType,
        ]);

        oublier_old();
    }

    /**
     * Verification du triplet, du type et des champs puis enregistrement (EF-03, EF-08, EF-09).
     */
    public function enregistrer(): void
    {
        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Votre session a expiré, merci de réessayer.');
            redirect('/demande');
        }

        $identification = $this->service->validerIdentification($_POST);

        if ($identification['erreurs'] !== []) {
            garder_old($_POST);

            foreach ($identification['erreurs'] as $erreur) {
                flash('danger', $erreur);
            }

            redirect('/demande');
        }

        $etudiant = $this->service->trouverEtudiant($identification['donnees']);

        if ($etudiant === null) {
            garder_old($_POST);
            // Message generique : ne pas indiquer quel champ est incorrect (RG-06).
            flash('danger', 'Les informations saisies ne correspondent à aucun étudiant inscrit.');
            redirect('/demande');
        }

        $type = $this->service->typeDocument((int) ($_POST['type_document_id'] ?? 0));

        if ($type === null) {
            garder_old($_POST);
            flash('danger', 'Veuillez choisir un type de document.');
            redirect('/demande');
        }

        $saisie = $_POST['champs'][$type['code']] ?? [];
        $champs = $this->service->validerInformations(
            $type['code'],
            is_array($saisie) ? $saisie : []
        );

        if ($champs['erreurs'] !== []) {
            garder_old($_POST);

            foreach ($champs['erreurs'] as $erreur) {
                flash('danger', $erreur);
            }

            redirect('/demande');
        }

        try {
            $numeroSuivi = $this->service->enregistrerDemande(
                (int) $etudiant['id'],
                $type,
                $champs['informations']
            );
        } catch (\Throwable $exception) {
            error_log('[demande] ' . $exception->getMessage());
            garder_old($_POST);
            flash('danger', 'Une erreur est survenue lors de l\'enregistrement. Merci de réessayer.');
            redirect('/demande');
        }

        oublier_old();

        $_SESSION['demande_numero'] = $numeroSuivi;

        redirect('/demande/succes');
    }

    /**
     * Page de confirmation (EF-11).
     */
    public function succes(): void
    {
        $numeroSuivi = $_SESSION['demande_numero'] ?? null;

        if ($numeroSuivi === null) {
            redirect('/demande');
        }

        unset($_SESSION['demande_numero']);

        view('demande/succes', [
            'pageTitle'   => 'Demande enregistrée',
            'numeroSuivi' => $numeroSuivi,
        ]);
    }
}
