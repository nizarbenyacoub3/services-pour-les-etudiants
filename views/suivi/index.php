<?php
$classesStatut = [
    'EN_ATTENTE' => 'warning',
    'ACCEPTEE'   => 'success',
    'REFUSEE'    => 'danger',
];
?>
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">Suivi de demande</div>
            <div class="card-body">
                <p class="text-muted mb-4">
                    Saisissez le numéro de suivi reçu lors de votre demande et votre adresse email universitaire.
                </p>

                <form method="post" action="<?= e(url('/suivi')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="form-group">
                        <label for="numero_suivi">Numéro de suivi</label>
                        <input type="text" class="form-control" id="numero_suivi" name="numero_suivi"
                               value="<?= e(old('numero_suivi', $numeroLien ?? '')) ?>" placeholder="DEM-20261213-01234"
                               maxlength="18" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Adresse email universitaire</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e(old('email')) ?>" placeholder="prenom.nom@etu.uae.ac.ma" required
                               <?= !empty($numeroLien) && old('numero_suivi') === '' ? 'autofocus' : '' ?>>
                    </div>

                    <button type="submit" class="btn btn-primary">Consulter</button>
                    <a href="<?= e(url('/')) ?>" class="btn btn-link">Retour à l'accueil</a>
                </form>
            </div>
        </div>

        <?php if (!empty($resultat)): ?>
            <div class="card mt-4">
                <div class="card-header">Demande <?= e($resultat['numero_suivi']) ?></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Numéro de suivi</dt>
                        <dd class="col-sm-7"><?= e($resultat['numero_suivi']) ?></dd>

                        <dt class="col-sm-5">Type de document</dt>
                        <dd class="col-sm-7"><?= e($resultat['type_document']) ?></dd>

                        <dt class="col-sm-5">Date de soumission</dt>
                        <dd class="col-sm-7"><?= e(date('d/m/Y à H:i', strtotime($resultat['date_soumission']))) ?></dd>

                        <dt class="col-sm-5">Statut</dt>
                        <dd class="col-sm-7">
                            <span class="badge badge-<?= e($classesStatut[$resultat['statut']] ?? 'secondary') ?>">
                                <?= e($resultat['statut_libelle']) ?>
                            </span>
                        </dd>

                        <?php if (!empty($resultat['date_traitement'])): ?>
                            <dt class="col-sm-5">Date de traitement</dt>
                            <dd class="col-sm-7"><?= e(date('d/m/Y', strtotime($resultat['date_traitement']))) ?></dd>
                        <?php endif; ?>
                    </dl>

                    <?php if ($resultat['statut'] === 'REFUSEE'): ?>
                        <div class="alert alert-danger mt-3 mb-0">
                            <strong>Motif du refus :</strong><br>
                            <?= nl2br(e($resultat['motif_refus'] ?: 'Non précisé.')) ?>
                        </div>
                        <p class="small text-muted mt-3 mb-0">
                            Vous contestez cette décision ?
                            <a href="<?= e(url('/reclamation')) ?>">Déposer une réclamation</a>
                        </p>
                    <?php elseif ($resultat['statut'] === 'EN_ATTENTE'): ?>
                        <p class="small text-muted mt-3 mb-0">
                            Votre demande est en cours d'examen par le service de scolarité.
                            Vous serez informé(e) par email dès qu'elle sera traitée.
                        </p>
                    <?php elseif (!empty($resultat['document_disponible'])): ?>
                        <div class="mt-3">
                            <a href="<?= e(url('/suivi/document')) ?>" class="btn btn-success btn-sm">
                                <i class="fas fa-download"></i> Télécharger le document
                            </a>
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            Le document vous a également été envoyé par email.
                        </p>
                    <?php else: ?>
                        <p class="small text-muted mt-3 mb-0">
                            Le document vous a été transmis par email.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
