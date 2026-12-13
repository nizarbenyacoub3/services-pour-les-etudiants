<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;

/**
 * Connexion et deconnexion de l'administration (E5).
 *
 * EF-23 : interface de connexion identifiant + mot de passe.
 * EF-24 : verification des identifiants, message d'erreur sans detail.
 * EF-25 / RG-17 : l'acces aux pages /admin exige une session valide.
 * E5-4 : deconnexion et limitation des tentatives (RG-18).
 */
class AdminAuthController
{
    private AuthService $auth;

    public function __construct(?AuthService $auth = null)
    {
        $this->auth = $auth ?? new AuthService();
    }

    /**
     * GET /admin/login : formulaire de connexion.
     */
    public function formulaire(): void
    {
        if ($this->auth->adminConnecte() !== null) {
            redirect('/admin/reclamations');
        }

        view('admin/login', [
            'pageTitle' => 'Connexion administration',
        ]);

        oublier_old();
    }

    /**
     * POST /admin/login : verification des identifiants (EF-24).
     */
    public function connexion(): void
    {
        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Votre session a expiré, merci de réessayer.');
            redirect('/admin/login');
        }

        $login = trim((string) ($_POST['login'] ?? ''));
        $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
        $adresseIp = (string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue');

        $resultat = $this->auth->authentifier($login, $motDePasse, $adresseIp);

        if (!$resultat['ok']) {
            garder_old(['login' => $login]);
            flash('danger', $resultat['erreur'] ?? 'Connexion refusée.');
            redirect('/admin/login');
        }

        $this->auth->connecter($resultat['admin']);

        flash('success', 'Bienvenue ' . $resultat['admin']['nom'] . '.');
        redirect('/admin/reclamations');
    }

    /**
     * POST /admin/logout : deconnexion (E5-4).
     */
    public function deconnexion(): void
    {
        if (!csrf_valide($_POST['csrf_token'] ?? null)) {
            redirect('/admin/login');
        }

        $this->auth->deconnecter();

        flash('success', 'Vous êtes déconnecté.');
        redirect('/admin/login');
    }

    /**
     * GET /admin : redirige vers l'espace d'administration ou le login.
     */
    public function accueil(): void
    {
        redirect($this->auth->adminConnecte() !== null ? '/admin/reclamations' : '/admin/login');
    }
}
