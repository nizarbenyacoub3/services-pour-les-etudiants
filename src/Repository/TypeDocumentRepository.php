<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Acces aux types de documents (EF-05, RG-02).
 */
class TypeDocumentRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    public function actifs(): array
    {
        $requete = $this->pdo->query(
            'SELECT id, code, libelle FROM type_document WHERE actif = 1 ORDER BY id'
        );

        return $requete->fetchAll();
    }

    public function trouverParId(int $id): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, code, libelle FROM type_document WHERE id = :id AND actif = 1 LIMIT 1'
        );
        $requete->execute(['id' => $id]);

        $type = $requete->fetch();

        return $type ?: null;
    }
}
