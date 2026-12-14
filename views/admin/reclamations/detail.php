<?php
$classesStatut = [
    'EN_ATTENTE' => 'warning',
    'EN_COURS'   => 'info',
    'TRAITEE'    => 'success',
];
$statutsDemande = [
    'EN_ATTENTE' => 'En attente',
    'ACCEPTEE'   => 'Acceptée',
    'REFUSEE'    => 'Refusée',
];
?>
<div class="mb-3">
    <a href="<?= e(url('/admin/reclamations')) ?>" class="small">&larr; Retour à la liste</a>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Réclamation <?= e($reclamation['reference']) ?></h1>
    <span class="badge badge-<?= e($classesStatut[$reclamation['statut']] ?? 'secondary') ?> p-2">
        <?= e($statuts[$reclamation['statut']] ?? $reclamation['statut']) ?>
    </span>
</div>

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="card h-100">
            <div class="card-header">Réclamation</div>
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-4">Date de dépôt</dt>
                    <dd class="col-sm-8"><?= e(date('d/m/Y à H:i', strtotime($reclamation['date_depot']))) ?></dd>

                    <dt class="col-sm-4">Motif</dt>
                    <dd class="col-sm-8"><?= e($motifs[$reclamation['motif']] ?? $reclamation['motif']) ?></dd>

                    <?php if (!empty($reclamation['date_traitement'])): ?>
                        <dt class="col-sm-4">Traitée le</dt>
                        <dd class="col-sm-8"><?= e(date('d/m/Y à H:i', strtotime($reclamation['date_traitement']))) ?></dd>
                    <?php endif; ?>
                </dl>

                <h6>Description</h6>
                <p class="border rounded p-3 bg-light mb-0"><?= nl2br(e($reclamation['description'])) ?></p>
            </div>
        </div>
    </div>

    <div class="col-lg-5 mb-3">
        <div class="card mb-3">
            <div class="card-header">Étudiant</div>
            <div class="card-body">
                <p class="mb-1"><strong><?= e($reclamation['prenom'] . ' ' . $reclamation['nom']) ?></strong></p>
                <p class="mb-1 small"><?= e($reclamation['email']) ?></p>
                <p class="mb-0 small text-muted">
                    Apogée <?= e($reclamation['numero_apogee']) ?>
                    <?= $reclamation['filiere'] ? ' &middot; ' . e($reclamation['filiere']) : '' ?>
                    <?= $reclamation['niveau'] ? ' &middot; ' . e($reclamation['niveau']) : '' ?>
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Dossier associé</div>
            <div class="card-body">
                <?php if (empty($reclamation['demande_id'])): ?>
                    <p class="text-muted mb-0">Aucune demande rattachée à cette réclamation.</p>
                <?php else: ?>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-5">N° de suivi</dt>
                        <dd class="col-sm-7"><?= e($reclamation['numero_suivi']) ?></dd>

                        <dt class="col-sm-5">Document</dt>
                        <dd class="col-sm-7"><?= e($reclamation['demande_type']) ?></dd>

                        <dt class="col-sm-5">Soumise le</dt>
                        <dd class="col-sm-7"><?= e(date('d/m/Y', strtotime($reclamation['demande_date']))) ?></dd>

                        <dt class="col-sm-5">Statut</dt>
                        <dd class="col-sm-7"><?= e($statutsDemande[$reclamation['demande_statut']] ?? $reclamation['demande_statut']) ?></dd>

                        <?php if ($reclamation['demande_statut'] === 'REFUSEE'): ?>
                            <dt class="col-sm-5">Motif du refus</dt>
                            <dd class="col-sm-7"><?= nl2br(e($reclamation['demande_motif_refus'])) ?></dd>
                        <?php endif; ?>
                    </dl>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Traitement</div>
    <div class="card-body">
        <?php foreach ($reponses as $reponse): ?>
            <div class="border rounded p-3 mb-3">
                <div class="small text-muted mb-2">
                    Réponse de <?= e($reponse['administrateur']) ?>
                    le <?= e(date('d/m/Y à H:i', strtotime($reponse['date_reponse']))) ?>
                    &middot;
                    <?= (int) $reponse['envoye_par_email'] === 1
                        ? '<span class="text-success">envoyée par email</span>'
                        : '<span class="text-danger">email non envoyé</span>' ?>
                </div>
                <?= nl2br(e($reponse['contenu'])) ?>
            </div>
        <?php endforeach; ?>

        <?php if ($reclamation['statut'] === 'EN_ATTENTE'): ?>
            <p>Prenez en charge cette réclamation avant de rédiger une réponse.</p>
            <form method="post" action="<?= e(url('/admin/reclamations/prendre-en-charge')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $reclamation['id'] ?>">
                <button type="submit" class="btn btn-primary">Prendre en charge</button>
            </form>
        <?php elseif ($reclamation['statut'] === 'EN_COURS'): ?>
            <form method="post" action="<?= e(url('/admin/reclamations/repondre')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $reclamation['id'] ?>">

                <div class="form-group">
                    <label for="contenu">Réponse à l'étudiant</label>
                    <textarea class="form-control" id="contenu" name="contenu" rows="6"
                              maxlength="5000" required><?= e(old('contenu')) ?></textarea>
                    <small class="form-text text-muted">
                        La réponse est envoyée par email à <?= e($reclamation['email']) ?>
                        et la réclamation passe au statut « Traitée ».
                    </small>
                </div>

                <button type="submit" class="btn btn-primary">Envoyer la réponse</button>
            </form>
        <?php elseif ($reponses === []): ?>
            <p class="text-muted mb-0">Réclamation traitée.</p>
        <?php endif; ?>
    </div>
</div>
