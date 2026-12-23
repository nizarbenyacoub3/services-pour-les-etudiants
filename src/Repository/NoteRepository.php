<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Acces aux notes et resultats des etudiants (table `note`).
 */
class NoteRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /**
     * Notes d'un etudiant pour une annee et un semestre donnes.
     */
    public function pourEtudiantAnneeSemestre(int $etudiantId, string $annee, string $semestre): array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, module, note, bareme, resultat, session, points_jury
             FROM note
             WHERE etudiant_id = :etudiant_id
               AND annee_universitaire = :annee
               AND semestre = :semestre
             ORDER BY id ASC'
        );
        $requete->execute([
            'etudiant_id' => $etudiantId,
            'annee'       => $annee,
            'semestre'    => $semestre,
        ]);

        return $requete->fetchAll();
    }

    /**
     * Notes d'un etudiant pour une annee universitaire complete (tous semestres).
     */
    public function pourEtudiantAnnee(int $etudiantId, string $annee): array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, semestre, module, note, bareme, resultat, session, points_jury
             FROM note
             WHERE etudiant_id = :etudiant_id
               AND annee_universitaire = :annee
             ORDER BY semestre ASC, id ASC'
        );
        $requete->execute([
            'etudiant_id' => $etudiantId,
            'annee'       => $annee,
        ]);

        return $requete->fetchAll();
    }
}
