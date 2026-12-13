<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\AdministrateurRepository;

/**
 * Authentification de l'administration (E5 : EF-23 a EF-25, RG-17, RG-18).
 *
 * Regles appliquees :
 * - E5-1 : le mot de passe n'est jamais compare en clair, uniquement via
 *          password_verify() sur le hash stocke (ENF-02).
 * - E5-3 : l'administrateur connecte est conserve en session sous
 *          $_SESSION['admin'] (id, login, nom).
 * - E5-4 : apres MAX_TENTATIVES echecs sur FENETRE_MINUTES, le couple
 *          login + IP est temporairement bloque.
 */
class AuthService
{
    /** Nombre d'echecs autorises avant blocage. */
    public const MAX_TENTATIVES = 5;

    /** Duree de la fenetre de comptage, en minutes. */
    public const FENETRE_MINUTES = 15;

    /**
     * Hash factice : permet de garder un temps de reponse constant quand le
     * login n'existe pas (limite l'enumeration des comptes).
     */
    private const HASH_FACTICE = '$2y$12$SoXJK42HJdrNjHO3YRkeUO5MtWtg50Dm54fDvJUOjxE9jwzRTbioK';

    private AdministrateurRepository $administrateurs;

    public function __construct(?AdministrateurRepository $administrateurs = null)
    {
        $this->administrateurs = $administrateurs ?? new AdministrateurRepository();
    }

    /**
     * Verifie les identifiants et renvoie le resultat.
     *
     * @return array{ok: bool, admin?: array, erreur?: string}
     */
    public function authentifier(string $login, string $motDePasse, string $adresseIp): array
    {
        $login = trim($login);

        if ($login === '' || $motDePasse === '') {
            return ['ok' => false, 'erreur' => 'Veuillez saisir votre identifiant et votre mot de passe.'];
        }

        $this->administrateurs->purgerTentatives();

        if ($this->estBloque($login, $adresseIp)) {
            $minutes = $this->minutesRestantes($login, $adresseIp);

            return [
                'ok'     => false,
                'erreur' => sprintf(
                    'Trop de tentatives échouées. Réessayez dans %d minute%s.',
                    $minutes,
                    $minutes > 1 ? 's' : ''
                ),
            ];
        }

        $administrateur = $this->administrateurs->trouverParLogin($login);

        $hash = $administrateur['mot_de_passe_hash'] ?? self::HASH_FACTICE;
        $motDePasseValide = password_verify($motDePasse, $hash);
        $compteActif = $administrateur !== null && (int) $administrateur['actif'] === 1;

        $succes = $motDePasseValide && $compteActif;

        $this->administrateurs->enregistrerTentative($login, $adresseIp, $succes);

        if (!$succes) {
            return ['ok' => false, 'erreur' => 'Identifiant ou mot de passe incorrect.'];
        }

        // Rehash silencieux si l'algorithme par defaut a change (bonne pratique).
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->mettreAJourHash((int) $administrateur['id'], $motDePasse);
        }

        return [
            'ok'    => true,
            'admin' => [
                'id'    => (int) $administrateur['id'],
                'login' => (string) $administrateur['login'],
                'nom'   => (string) $administrateur['nom'],
            ],
        ];
    }

    /**
     * Ouvre la session administrateur (E5-3).
     *
     * session_regenerate_id(true) protege contre la fixation de session.
     */
    public function connecter(array $admin): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['admin'] = [
            'id'    => (int) $admin['id'],
            'login' => (string) $admin['login'],
            'nom'   => (string) $admin['nom'],
        ];
        $_SESSION['admin_connecte_le'] = time();

        unset($_SESSION['old']);
    }

    /**
     * Ferme la session administrateur (E5-4).
     */
    public function deconnecter(): void
    {
        unset($_SESSION['admin'], $_SESSION['admin_connecte_le']);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * Administrateur actuellement connecte, ou null.
     */
    public function adminConnecte(): ?array
    {
        $admin = $_SESSION['admin'] ?? null;

        return is_array($admin) && !empty($admin['id']) ? $admin : null;
    }

    /**
     * Le couple login + IP est-il temporairement bloque ?
     */
    public function estBloque(string $login, string $adresseIp): bool
    {
        return $this->administrateurs->compterEchecsRecents($login, $adresseIp, self::FENETRE_MINUTES)
            >= self::MAX_TENTATIVES;
    }

    /**
     * Minutes restantes avant la fin du blocage (au moins 1).
     */
    public function minutesRestantes(string $login, string $adresseIp): int
    {
        $secondes = $this->administrateurs->secondesDepuisDernierEchec($login, $adresseIp);

        if ($secondes === null) {
            return self::FENETRE_MINUTES;
        }

        return max(1, (int) ceil((self::FENETRE_MINUTES * 60 - $secondes) / 60));
    }

    /**
     * Enregistre un nouveau hash (utilise par tools/creer-admin.php).
     */
    public function mettreAJourHash(int $administrateurId, string $motDePasse): void
    {
        $this->administrateurs->mettreAJourHash($administrateurId, $motDePasse);
    }
}
