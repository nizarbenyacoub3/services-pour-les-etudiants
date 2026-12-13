<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\DemandeService;

/**
 * Parcours public de demande de document (EF-01 a EF-11).
 */
class DemandeController
{
    private DemandeService $service;

    public function __construct(?DemandeService $service = null)
    {
        $this->service = $service ?? new DemandeService();
    }

    /**
     * Etape 1 : formulaire d'identification.
     */
    public function formulaire(): void
    {
        view('demande/identification', ['pageTitle' => 'Demande de document']);
    }

    /**
     * Verification du triplet email + Apogee + CIN (EF-03).
     */
    public function verifier(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/demande');
        }

        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Votre session a expiré, merci de réessayer.');
            redirect('/demande');
        }

        $resultat = $this->service->validerIdentification($_POST);

        if ($resultat['erreurs'] !== []) {
            garder_old($_POST);

            foreach ($resultat['erreurs'] as $erreur) {
                flash('danger', $erreur);
            }

            redirect('/demande');
        }

        $etudiant = $this->service->trouverEtudiant($resultat['donnees']);

        if ($etudiant === null) {
            garder_old($_POST);
            // Message generique : ne pas indiquer quel champ est incorrect (RG-06).
            flash('danger', 'Les informations saisies ne correspondent à aucun étudiant inscrit.');
            redirect('/demande');
        }

        oublier_old();

        $_SESSION['demande_etudiant'] = [
            'id'     => (int) $etudiant['id'],
            'email'  => $etudiant['email'],
            'nom'    => $etudiant['nom'],
            'prenom' => $etudiant['prenom'],
        ];

        redirect('/demande/document');
    }

    /**
     * Etape 2 : choix du type de document et champs complementaires (EF-05, EF-06).
     */
    public function document(): void
    {
        $etudiant = $_SESSION['demande_etudiant'] ?? null;

        if ($etudiant === null) {
            flash('warning', 'Veuillez vous identifier avant de choisir un document.');
            redirect('/demande');
        }

        $types = $this->service->typesDocuments();
        $champsParType = [];

        foreach ($types as $type) {
            $champsParType[$type['code']] = $this->service->champsPourType($type['code']);
        }

        view('demande/document', [
            'pageTitle'     => 'Choix du document',
            'etudiant'      => $etudiant,
            'types'         => $types,
            'champsParType' => $champsParType,
        ]);
    }

    /**
     * Enregistrement de la demande (EF-08, EF-09).
     */
    public function enregistrer(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/demande/document');
        }

        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Votre session a expiré, merci de réessayer.');
            redirect('/demande/document');
        }

        $etudiant = $_SESSION['demande_etudiant'] ?? null;

        if ($etudiant === null) {
            flash('warning', 'Veuillez vous identifier avant de choisir un document.');
            redirect('/demande');
        }

        $type = $this->service->typeDocument((int) ($_POST['type_document_id'] ?? 0));

        if ($type === null) {
            garder_old($_POST);
            flash('danger', 'Veuillez choisir un type de document.');
            redirect('/demande/document');
        }

        $saisie = $_POST['champs'][$type['code']] ?? [];
        $resultat = $this->service->validerInformations(
            $type['code'],
            is_array($saisie) ? $saisie : []
        );

        if ($resultat['erreurs'] !== []) {
            garder_old($_POST);

            foreach ($resultat['erreurs'] as $erreur) {
                flash('danger', $erreur);
            }

            redirect('/demande/document');
        }

        try {
            $numeroSuivi = $this->service->enregistrerDemande(
                (int) $etudiant['id'],
                $type,
                $resultat['informations']
            );
        } catch (\Throwable $exception) {
            flash('danger', 'Une erreur est survenue lors de l\'enregistrement. Merci de réessayer.');
            redirect('/demande/document');
        }

        unset($_SESSION['demande_etudiant']);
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

    /**
     * Abandon du parcours (retour a l'etape 1).
     */
    public function annuler(): void
    {
        unset($_SESSION['demande_etudiant']);
        oublier_old();

        redirect('/demande');
    }
}
