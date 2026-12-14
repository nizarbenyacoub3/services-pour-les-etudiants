<?php
$motifChoisi = old('motif');
?>
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">Déposer une réclamation</div>
            <div class="card-body">
                <p class="text-muted mb-4">
                    Retard de traitement, refus contesté ou problème technique : décrivez votre situation,
                    le service de scolarité vous répondra par email.
                </p>

                <form method="post" action="<?= e(url('/reclamation')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="form-group">
                        <label for="email">Adresse email universitaire</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e(old('email')) ?>" placeholder="prenom.nom@etu.uae.ac.ma" required>
                    </div>

                    <div class="form-group">
                        <label for="numero_suivi">Numéro de suivi <span class="text-muted">(facultatif)</span></label>
                        <input type="text" class="form-control" id="numero_suivi" name="numero_suivi"
                               value="<?= e(old('numero_suivi')) ?>" placeholder="DEM-20261213-01234" maxlength="18">
                        <small class="form-text text-muted">
                            Renseignez-le si votre réclamation concerne une demande existante.
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="motif">Motif</label>
                        <select class="form-control" id="motif" name="motif" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($motifs as $code => $libelle): ?>
                                <option value="<?= e($code) ?>" <?= $motifChoisi === $code ? 'selected' : '' ?>>
                                    <?= e($libelle) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="description">Description du problème</label>
                        <textarea class="form-control" id="description" name="description" rows="5"
                                  minlength="10" maxlength="2000" required><?= e(old('description')) ?></textarea>
                        <small class="form-text text-muted">Entre 10 et 2000 caractères.</small>
                    </div>

                    <button type="submit" class="btn btn-primary">Envoyer la réclamation</button>
                    <a href="<?= e(url('/')) ?>" class="btn btn-link">Annuler</a>
                </form>
            </div>
        </div>
    </div>
</div>
