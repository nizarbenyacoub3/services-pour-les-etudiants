<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Pages publiques statiques.
 *
 * Le suivi et les reclamations ont leurs propres controleurs
 * (SuiviController, ReclamationController).
 */
class PageController
{
    public function accueil(): void
    {
        view('home', ['pageTitle' => 'Accueil']);
    }
}
