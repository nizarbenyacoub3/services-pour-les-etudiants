<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Identification de l'étudiant</div>
            <div class="card-body">
                <p class="text-muted mb-4">Renseignez les trois informations de votre dossier.</p>

                <form method="post" action="<?= e(url('/demande/verifier')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="form-group">
                        <label for="email">Adresse email universitaire</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e(old('email')) ?>" required>
                        <small class="form-text text-muted">Format : prenom.nom@etu.uae.ac.ma</small>
                    </div>

                    <div class="form-group">
                        <label for="numero_apogee">Numéro Apogée</label>
                        <input type="text" class="form-control" id="numero_apogee" name="numero_apogee"
                               value="<?= e(old('numero_apogee')) ?>" maxlength="8" required>
                        <small class="form-text text-muted">8 chiffres</small>
                    </div>

                    <div class="form-group">
                        <label for="cin">CIN</label>
                        <input type="text" class="form-control" id="cin" name="cin"
                               value="<?= e(old('cin')) ?>" maxlength="8" required>
                        <small class="form-text text-muted">2 lettres suivies de 5 chiffres (ex. AB12345)</small>
                    </div>

                    <button type="submit" class="btn btn-primary">Continuer</button>
                    <a href="<?= e(url('/')) ?>" class="btn btn-link">Annuler</a>
                </form>
            </div>
        </div>
    </div>
</div>
