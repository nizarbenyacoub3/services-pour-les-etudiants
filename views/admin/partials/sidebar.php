
<?php
$adminNom = $_SESSION['admin']['nom'] ?? 'Administrateur';

$cheminActuel = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

$basePath = rtrim(
    str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')),
    '/'
);

$url = static function (string $path) use ($basePath): string {
    return $basePath . '/' . ltrim($path, '/');
};
?>

<!-- Barre latérale -->
<aside class="admin-sidebar">

    <div class="sidebar-brand">
        <div class="sidebar-logo">
            <i class="fas fa-university"></i>
        </div>

        <div>
            <h5>Services Étudiants</h5>
            <small>Administration</small>
        </div>
    </div>

    <div class="sidebar-admin">
        <div class="admin-avatar">
            <i class="fas fa-user-shield"></i>
        </div>

        <div>
            <strong><?= e($adminNom) ?></strong>
            <small>Administrateur</small>
        </div>
    </div>

    <nav class="sidebar-navigation">

        <div class="sidebar-section-title">
            MENU PRINCIPAL
        </div>

        <a href="<?= e($url('/admin/dashboard')) ?>"
            class="sidebar-link <?= $cheminActuel === $url('/admin/dashboard') ? 'active' : '' ?>">
            <i class="fas fa-chart-pie"></i>
            <span>Tableau de bord</span>
        </a>

        <a href="<?= e($url('/admin/demandes')) ?>"
            class="sidebar-link <?= strpos((string) $cheminActuel, $url('/admin/demandes')) === 0 ? 'active' : '' ?>">
            <i class="fas fa-file-alt"></i>
            <span>Demandes</span>
        </a>

        <a href="<?= e($url('/admin/historique')) ?>"
            class="sidebar-link <?= $cheminActuel === $url('/admin/historique') ? 'active' : '' ?>">
            <i class="fas fa-history"></i>
            <span>Historique</span>
        </a>

        <a href="<?= e($url('/admin/reclamations')) ?>"
            class="sidebar-link <?= $cheminActuel === $url('/admin/reclamations') ? 'active' : '' ?>">
            <i class="fas fa-exclamation-circle"></i>
            <span>Réclamations</span>
        </a>

        <a href="<?= e($url('/')) ?>" class="sidebar-link">
            <i class="fas fa-globe"></i>
            <span>Site public</span>
        </a>

    </nav>

    <div class="sidebar-bottom">
        <form action="<?= e($url('/admin/logout')) ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <button type="submit" class="sidebar-logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </button>
        </form>
    </div>

</aside>

<!-- Zone principale -->
<div class="admin-main">
    <header class="admin-topbar">
        <div>
            <h6>Espace d'administration</h6>
            <small>Services pour les étudiants</small>
        </div>

        <div class="topbar-user">
            <i class="fas fa-user-circle"></i>
            <span><?= e($adminNom) ?></span>
        </div>
    </header>

    <main class="admin-content">
        <?php foreach (recuperer_flash() as $message): ?>
            <div class="alert alert-<?= e($message['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($message['message']) ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Fermer">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endforeach; ?>
