<?php
/** @var bool $bloque */
$bloque = $bloque ?? false;
?>
<div class="row justify-content-center">
    <div class="col-12 col-md-7 col-lg-5">
        <div class="card shadow-sm mt-4">
            <div class="card-body p-4">
                <h1 class="h4 mb-1">
                    <i class="fas fa-lock text-primary"></i> Espace administration
                </h1>
                <p class="text-muted mb-4">Connexion réservée au personnel habilité.</p>

                <?php if ($bloque): ?>
                    <div class="alert alert-warning" role="alert">
                        <i class="fas fa-exclamation-triangle"></i>
                        Trop de tentatives échouées. Le compte est temporairement bloqué.
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/admin/login') ?>" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="form-group">
                        <label for="login">Identifiant</label>
                        <input type="text"
                               class="form-control"
                               id="login"
                               name="login"
                               value="<?= e(old('login')) ?>"
                               autocomplete="username"
                               autofocus
                               required>
                    </div>

                    <div class="form-group">
                        <label for="mot_de_passe">Mot de passe</label>
                        <div class="input-group">
                            <input type="password"
                                   class="form-control"
                                   id="mot_de_passe"
                                   name="mot_de_passe"
                                   autocomplete="current-password"
                                   required>
                            <div class="input-group-append">
                                <button type="button"
                                        class="btn btn-outline-secondary"
                                        id="afficherMotDePasse"
                                        aria-label="Afficher le mot de passe">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-sign-in-alt"></i> Se connecter
                    </button>
                </form>

                <hr>

                <p class="small text-muted mb-0">
                    <i class="fas fa-info-circle"></i>
                    Compte de démonstration : <code>admin</code> / <code>admin123</code>
                </p>
                <p class="small text-muted mb-0">
                    Accès étudiant : <a href="<?= e(rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/') ?>">retour à l'accueil</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        var bouton = document.getElementById('afficherMotDePasse');
        var champ = document.getElementById('mot_de_passe');

        if (bouton && champ) {
            bouton.addEventListener('click', function () {
                var visible = champ.type === 'text';
                champ.type = visible ? 'password' : 'text';
                bouton.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
            });
        }
    })();
</script>
