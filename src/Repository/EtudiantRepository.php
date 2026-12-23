<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Acces aux etudiants (base pre-remplie).
 */
class EtudiantRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * Verifie le triplet email + numero Apogee + CIN (EF-03, RG-05).
     * Les trois valeurs doivent appartenir au meme etudiant.
     */
    public function trouverParIdentifiants(string $email, string $numeroApogee, string $cin): ?array
    {
        $sql = 'SELECT id, email, numero_apogee, cin, cne, nom, prenom,
                       date_naissance, lieu_naissance, filiere, niveau
                FROM etudiant
                WHERE email = :email
                  AND numero_apogee = :numero_apogee
                  AND cin = :cin
                LIMIT 1';

        $requete = $this->pdo->prepare($sql);
        $requete->execute([
            'email'         => $email,
            'numero_apogee' => $numeroApogee,
            'cin'           => $cin,
        ]);

        $etudiant = $requete->fetch();

        return $etudiant ?: null;
    }

    public function trouverParEmail(string $email): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, email, nom, prenom FROM etudiant WHERE email = :email LIMIT 1'
        );
        $requete->execute(['email' => $email]);

        $etudiant = $requete->fetch();

        return $etudiant ?: null;
    }

    public function trouverParId(int $id): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, email, numero_apogee, cin, cne, nom, prenom,
                    date_naissance, lieu_naissance, filiere, niveau
             FROM etudiant WHERE id = :id LIMIT 1'
        );
        $requete->execute(['id' => $id]);

        $etudiant = $requete->fetch();

        return $etudiant ?: null;
    }
}
