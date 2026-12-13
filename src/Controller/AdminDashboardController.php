<?php
declare(strict_types=1);

namespace App\Controller;

use App\Repository\DemandeRepository;

class AdminDashboardController
{
    private DemandeRepository $demandeRepository;

    public function __construct()
    {
        $this->demandeRepository = new DemandeRepository();
    }

    public function index(): void
    {
        // Vérifier que l'administrateur est connecté.
        if (
            !isset($_SESSION['admin']) ||
            !is_array($_SESSION['admin']) ||
            !isset($_SESSION['admin']['id'])
        ) {
            flash('warning', 'Veuillez vous connecter pour accéder au tableau de bord.');
            redirect('/admin/login');
            return;
        }

        // Récupérer les statistiques des demandes.
        $statistiques = $this->demandeRepository->compterParStatut();

        // Récupérer la répartition des demandes par type de document.
        $repartitionTypes = $this->demandeRepository->compterParTypeDocument();

        // Afficher le tableau de bord administrateur.
        admin_view('dashboard', [
            'pageTitle' => 'Tableau de bord administrateur',
            'administrateur' => $_SESSION['admin'],
            'statistiques' => $statistiques,
            'repartitionTypes' => $repartitionTypes,
        ]);
    }
}
