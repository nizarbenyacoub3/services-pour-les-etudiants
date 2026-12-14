<?php
$messagesFlash = recuperer_flash();
$uriCourante = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$basePath = base_path();
if ($basePath !== '' && strpos($uriCourante, $basePath) === 0) {
    $uriCourante = substr($uriCourante, strlen($basePath));
}
$uriCourante = $uriCourante === '' ? '/' : $uriCourante;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= e($pageTitle ?? '') ?> | <?= e((string) config('app.name')) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body>

<nav class="navbar navbar-expand-md navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= e(url('/')) ?>">Services pour les étudiants</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#menuPrincipal"
                aria-controls="menuPrincipal" aria-expanded="false" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuPrincipal">
            <ul class="navbar-nav ml-auto">
                <li class="nav-item<?= $uriCourante === '/' ? ' active' : '' ?>">
                    <a class="nav-link" href="<?= e(url('/')) ?>">Accueil</a>
                </li>
                <li class="nav-item<?= strpos((string) $uriCourante, '/demande') === 0 ? ' active' : '' ?>">
                    <a class="nav-link" href="<?= e(url('/demande')) ?>">Demande</a>
                </li>
                <li class="nav-item<?= $uriCourante === '/suivi' ? ' active' : '' ?>">
                    <a class="nav-link" href="<?= e(url('/suivi')) ?>">Suivi</a>
                </li>
                <li class="nav-item<?= $uriCourante === '/reclamation' ? ' active' : '' ?>">
                    <a class="nav-link" href="<?= e(url('/reclamation')) ?>">Réclamation</a>
                </li>
                <?php $adminSession = $_SESSION['admin'] ?? null; ?>
                <?php if (is_array($adminSession) && !empty($adminSession['id'])): ?>
                    <li class="nav-item<?= strpos((string) $uriCourante, '/admin') === 0 ? ' active' : '' ?>">
                        <a class="nav-link" href="<?= e(url('/admin/dashboard')) ?>">Administration</a>
                    </li>
                    <li class="nav-item d-flex align-items-center">
                        <span class="navbar-text text-white-50 small mr-2 d-none d-lg-inline">
                            <?= e((string) $adminSession['nom']) ?>
                        </span>
                        <form method="post" action="<?= e(url('/admin/logout')) ?>" class="my-1">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-light" title="Se déconnecter">
                                <i class="fas fa-sign-out-alt"></i>
                            </button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item<?= strpos((string) $uriCourante, '/admin') === 0 ? ' active' : '' ?>">
                        <a class="nav-link" href="<?= e(url('/admin/login')) ?>">Connexion</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php if ($messagesFlash !== []): ?>
        <?php foreach ($messagesFlash as $message): ?>
            <div class="alert alert-<?= e($message['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($message['message']) ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Fermer">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
