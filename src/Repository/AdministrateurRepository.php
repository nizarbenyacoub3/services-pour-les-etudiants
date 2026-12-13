<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Acces aux comptes administrateurs et aux tentatives de connexion (E5).
 *
 * - E5-1 : lecture du compte et de son hash (password_hash / password_verify).
 * - E5-4 : journal des tentatives pour limiter les essais (RG-18).
 */
class AdministrateurRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * Retrouve un administrateur par son identifiant de connexion.
     *
     * @return array|null id, login, mot_de_passe_hash, nom, actif, date_creation
     */
    public function trouverParLogin(string $login): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, login, mot_de_passe_hash, nom, actif, date_creation
             FROM administrateur
             WHERE login = :login
             LIMIT 1'
        );
        $requete->execute(['login' => $login]);

        $administrateur = $requete->fetch();

        return $administrateur ?: null;
    }

    /**
     * Enregistre une tentative de connexion (reussie ou non).
     */
    public function enregistrerTentative(string $login, string $adresseIp, bool $succes): void
    {
        $requete = $this->pdo->prepare(
            'INSERT INTO tentative_connexion (login, adresse_ip, succes)
             VALUES (:login, :adresse_ip, :succes)'
        );
        $requete->execute([
            'login'      => mb_substr($login, 0, 50),
            'adresse_ip' => mb_substr($adresseIp, 0, 45),
            'succes'     => $succes ? 1 : 0,
        ]);
    }

    /**
     * Nombre d'echecs recents pour un couple login + adresse IP.
     *
     * Le calcul utilise l'horloge de MySQL : PHP et MySQL peuvent avoir des
     * fuseaux differents, ce qui fausserait une comparaison cote PHP.
     */
    public function compterEchecsRecents(string $login, string $adresseIp, int $minutes): int
    {
        $requete = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM tentative_connexion
             WHERE login = :login
               AND adresse_ip = :adresse_ip
               AND succes = 0
               AND TIMESTAMPDIFF(MINUTE, date_tentative, NOW()) < :minutes'
        );
        $requete->execute([
            'login'      => $login,
            'adresse_ip' => $adresseIp,
            'minutes'    => max(1, $minutes),
        ]);

        return (int) $requete->fetchColumn();
    }

    /**
     * Secondes ecoulees depuis le dernier echec (horloge MySQL), ou null.
     */
    public function secondesDepuisDernierEchec(string $login, string $adresseIp): ?int
    {
        $requete = $this->pdo->prepare(
            'SELECT TIMESTAMPDIFF(SECOND, MAX(date_tentative), NOW())
             FROM tentative_connexion
             WHERE login = :login AND adresse_ip = :adresse_ip AND succes = 0'
        );
        $requete->execute([
            'login'      => $login,
            'adresse_ip' => $adresseIp,
        ]);

        $secondes = $requete->fetchColumn();

        return $secondes === null || $secondes === false ? null : (int) $secondes;
    }

    /**
     * Met a jour le hash du mot de passe d'un compte (E5-1).
     */
    public function mettreAJourHash(int $administrateurId, string $motDePasse): void
    {
        $requete = $this->pdo->prepare(
            'UPDATE administrateur SET mot_de_passe_hash = :hash WHERE id = :id'
        );
        $requete->execute([
            'hash' => password_hash($motDePasse, PASSWORD_DEFAULT),
            'id'   => $administrateurId,
        ]);
    }

    /**
     * Purge les tentatives anciennes (appele a chaque nouvelle tentative).
     */
    public function purgerTentatives(int $jours = 7): void
    {
        $requete = $this->pdo->prepare(
            'DELETE FROM tentative_connexion
             WHERE TIMESTAMPDIFF(DAY, date_tentative, NOW()) > :jours'
        );
        $requete->execute(['jours' => max(1, $jours)]);
    }
}
