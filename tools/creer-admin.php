<?php
declare(strict_types=1);

/**
 * Creation ou mise a jour d'un compte administrateur (E5-1).
 *
 * Usage :
 *   php tools/creer-admin.php <login> "<Nom affiche>" <mot_de_passe>
 *
 * Exemple :
 *   php tools/creer-admin.php scolarite "Service de scolarite" MonMotDePasse2026!
 *
 * Le mot de passe n'est jamais stocke en clair : seul le hash
 * (password_hash) est enregistre en base (ENF-02, RG-18).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script s'execute en ligne de commande uniquement.\n");
}

require dirname(__DIR__) . '/config/config.php';
require dirname(__DIR__) . '/config/database.php';

$login = trim((string) ($argv[1] ?? ''));
$nom = trim((string) ($argv[2] ?? ''));
$motDePasse = (string) ($argv[3] ?? '');

if ($login === '' || $nom === '' || $motDePasse === '') {
    fwrite(STDERR, "Usage : php tools/creer-admin.php <login> \"<Nom>\" <mot_de_passe>\n");
    exit(1);
}

if (strlen($motDePasse) < 8) {
    fwrite(STDERR, "Erreur : le mot de passe doit contenir au moins 8 caracteres.\n");
    exit(1);
}

$pdo = db();
$hash = password_hash($motDePasse, PASSWORD_DEFAULT);

$recherche = $pdo->prepare('SELECT id FROM administrateur WHERE login = :login LIMIT 1');
$recherche->execute(['login' => $login]);
$id = $recherche->fetchColumn();

if ($id !== false) {
    $miseAJour = $pdo->prepare(
        'UPDATE administrateur SET mot_de_passe_hash = :hash, nom = :nom, actif = 1 WHERE id = :id'
    );
    $miseAJour->execute(['hash' => $hash, 'nom' => $nom, 'id' => (int) $id]);
    echo "Compte mis a jour : {$login}\n";
} else {
    $insertion = $pdo->prepare(
        'INSERT INTO administrateur (login, mot_de_passe_hash, nom, actif) VALUES (:login, :hash, :nom, 1)'
    );
    $insertion->execute(['login' => $login, 'hash' => $hash, 'nom' => $nom]);
    echo "Compte cree : {$login}\n";
}

echo "Le mot de passe a ete stocke sous forme de hash (bcrypt).\n";
