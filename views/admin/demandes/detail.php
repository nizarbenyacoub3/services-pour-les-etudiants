<?php
$classesStatut = [
    'EN_ATTENTE' => 'warning',
    'ACCEPTEE'   => 'success',
    'REFUSEE'    => 'danger',
];

$libellesAction = [
    'ACCEPTATION_DEMANDE'    => 'Acceptation de la demande',
    'REFUS_DEMANDE'          => 'Refus de la demande',
    'GENERATION_DOCUMENT'    => 'Génération du document',
    'TELEVERSEMENT_DOCUMENT' => 'Téléversement du document',
];

$enAttente = $demande['statut'] === 'EN_ATTENTE';
?>
<div class="mb-3">
    <a href="<?= e(url('/admin/demandes')) ?>" class="small">&larr; Retour à la liste</a>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <h1 class="h4 mb-0">Demande <?= e($demande['numero_suivi']) ?></h1>
    <span class="badge badge-<?= e($classesStatut[$demande['statut']] ?? 'secondary') ?> p-2">
        <?= e($statuts[$demande['statut']] ?? $demande['statut']) ?>
    </span>
</div>

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="card h-100">
            <div class="card-header">Demande</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Type de document</dt>
                    <dd class="col-sm-8"><?= e($demande['type_document']) ?></dd>

                    <dt class="col-sm-4">Soumise le</dt>
                    <dd class="col-sm-8"><?= e(date('d/m/Y à H:i', strtotime($demande['date_soumission']))) ?></dd>

                    <?php if (!empty($demande['date_traitement'])): ?>
                        <dt class="col-sm-4">Traitée le</dt>
                        <dd class="col-sm-8"><?= e(date('d/m/Y à H:i', strtotime($demande['date_traitement']))) ?></dd>

                        <?php if (!empty($demande['administrateur_nom'])): ?>
                            <dt class="col-sm-4">Traitée par</dt>
                            <dd class="col-sm-8"><?= e($demande['administrateur_nom']) ?></dd>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($demande['statut'] === 'REFUSEE' && !empty($demande['motif_refus'])): ?>
                        <dt class="col-sm-4">Motif du refus</dt>
                        <dd class="col-sm-8"><?= nl2br(e($demande['motif_refus'])) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-5 mb-3">
        <div class="card h-100">
            <div class="card-header">Étudiant</div>
            <div class="card-body">
                <p class="mb-1"><strong><?= e($demande['prenom'] . ' ' . $demande['nom']) ?></strong></p>
                <p class="mb-1 small"><?= e($demande['email']) ?></p>
                <p class="mb-1 small text-muted">Apogée <?= e($demande['numero_apogee']) ?></p>
                <p class="mb-0 small text-muted">
                    <?= $demande['filiere'] ? e($demande['filiere']) : 'Filière non renseignée' ?>
                    <?= $demande['niveau'] ? ' &middot; ' . e($demande['niveau']) : '' ?>
                </p>
                <?php if (!empty($demande['cne'])): ?>
                    <p class="mb-0 small text-muted">
                        CNE <?= e($demande['cne']) ?>
                        <?= !empty($demande['date_naissance'])
                            ? ' &middot; né(e) le ' . e(date('d/m/Y', strtotime($demande['date_naissance'])))
                            : '' ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="card h-100">
            <div class="card-header">Informations complémentaires</div>
            <div class="card-body">
                <?php if ($informations === []): ?>
                    <p class="text-muted mb-0">Aucune information complémentaire.</p>
                <?php else: ?>
                    <dl class="row mb-0">
                        <?php foreach ($informations as $information): ?>
                            <dt class="col-sm-5"><?= e($information['libelle']) ?></dt>
                            <dd class="col-sm-7"><?= e($information['valeur']) ?></dd>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5 mb-3">
        <div class="card h-100">
            <div class="card-header">Document à envoyer</div>
            <div class="card-body">
                <?php if ($document !== null): ?>
                    <p class="mb-1"><strong><?= e($document['nom_fichier']) ?></strong></p>
                    <p class="small text-muted mb-2">
                        <?= e($document['type_mime'] ?: 'type inconnu') ?>
                        &middot; <?= e(number_format(((int) $document['taille']) / 1024, 1, ',', ' ')) ?> Ko
                    </p>
                    <a class="btn btn-outline-primary btn-sm"
                       href="<?= e(url('/admin/demandes/document')) ?>?id=<?= (int) $demande['id'] ?>"
                       target="_blank" rel="noopener">Consulter le document</a>
                <?php else: ?>
                    <p class="text-muted mb-0">Aucun document généré pour le moment.</p>
                <?php endif; ?>

                <?php if ($enAttente): ?>
                    <hr>
                    <h6><?= $document !== null ? 'Régénérer le document' : 'Générer le document' ?></h6>
                    <p class="small text-muted">
                        Le document est construit à partir du dossier de l'étudiant
                        (notes, filière et informations de la demande).
                    </p>
                    <form method="post" action="<?= e(url('/admin/demandes/generer')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $demande['id'] ?>">
                        <button type="submit" class="btn btn-secondary btn-sm">
                            <i class="fas fa-file-pdf"></i>
                            <?= $document !== null ? 'Régénérer le document' : 'Générer le document' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">Traitement</div>
    <div class="card-body">
        <?php if ($enAttente): ?>
            <div class="row">
                <div class="col-md-5 mb-3">
                    <h6>Accepter</h6>
                    <p class="small text-muted">
                        Passe la demande au statut « Acceptée », enregistre la date et l'administrateur,
                        puis notifie l'étudiant par email.
                    </p>
                    <form method="post" action="<?= e(url('/admin/demandes/accepter')) ?>"
                          onsubmit="return confirm('Accepter cette demande ?');">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $demande['id'] ?>">
                        <button type="submit" class="btn btn-success">Accepter la demande</button>
                    </form>
                </div>

                <div class="col-md-7 mb-3">
                    <h6>Refuser</h6>
                    <form method="post" action="<?= e(url('/admin/demandes/refuser')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $demande['id'] ?>">

                        <div class="form-group mb-2">
                            <label for="motif">Motif du refus (obligatoire)</label>
                            <textarea class="form-control" id="motif" name="motif" rows="3"
                                      maxlength="1000" required><?= e(old('motif')) ?></textarea>
                            <small class="form-text text-muted">
                                Le motif est transmis à l'étudiant et enregistré dans le dossier.
                            </small>
                        </div>

                        <button type="submit" class="btn btn-danger">Refuser la demande</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-secondary mb-0">
                Cette demande a été traitée
                <?php if (!empty($demande['date_traitement'])): ?>
                    le <?= e(date('d/m/Y à H:i', strtotime($demande['date_traitement']))) ?>
                <?php endif; ?>
                <?php if (!empty($demande['administrateur_nom'])): ?>
                    par <?= e($demande['administrateur_nom']) ?>
                <?php endif; ?>.
                Son statut est verrouillé et ne peut plus être modifié.
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">Journal des actions</div>
    <div class="card-body">
        <?php if ($actions === []): ?>
            <p class="text-muted mb-0">Aucune action enregistrée.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="thead-light">
                    <tr>
                        <th>Date</th>
                        <th>Action</th>
                        <th>Administrateur</th>
                        <th>Détails</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($actions as $action): ?>
                        <tr>
                            <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($action['date_action']))) ?></td>
                            <td><?= e($libellesAction[$action['action']] ?? $action['action']) ?></td>
                            <td><?= e($action['administrateur']) ?></td>
                            <td class="small text-muted"><?= e($action['details']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
