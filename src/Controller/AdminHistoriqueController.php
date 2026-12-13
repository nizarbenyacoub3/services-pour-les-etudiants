<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\DemandeAdminService;

/**
 * Historique et recherche des demandes traitees (E8 : EF-38 a EF-40).
 */
class AdminHistoriqueController
{
    private DemandeAdminService $service;

    public function __construct(?DemandeAdminService $service = null)
    {
        $this->service = $service ?? new DemandeAdminService();
    }

    /**
     * Demandes acceptees/refusees avec recherche multicritere (EF-38, EF-39, EF-40).
     */
    public function index(): void
    {
        $this->exigerAdmin();

        $resultat = $this->service->historique($_GET, (int) ($_GET['page'] ?? 1));

        admin_view('historique/liste', [
            'pageTitle' => 'Historique des demandes',
            'demandes'  => $resultat['demandes'],
            'total'     => $resultat['total'],
            'page'      => $resultat['page'],
            'pages'     => $resultat['pages'],
            'parPage'   => $resultat['parPage'],
            'filtres'   => $resultat['filtres'],
            'statuts'   => ['ACCEPTEE' => 'Acceptée', 'REFUSEE' => 'Refusée'],
            'types'     => $this->service->typesDocuments(),
        ]);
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
}
