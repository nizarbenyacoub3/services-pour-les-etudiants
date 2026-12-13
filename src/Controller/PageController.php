<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Pages publiques.
 */
class PageController
{
    public function accueil(): void
    {
        view('home', ['pageTitle' => 'Accueil']);
    }

    public function suivi(): void
    {
        view('pages/suivi', ['pageTitle' => 'Suivi de demande']);
    }

    public function reclamation(): void
    {
        view('pages/reclamation', ['pageTitle' => 'Réclamation']);
    }
}
