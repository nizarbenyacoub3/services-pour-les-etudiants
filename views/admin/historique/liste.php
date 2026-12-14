<?php
$classesStatut = [
    'ACCEPTEE' => 'success',
    'REFUSEE'  => 'danger',
];

$statutFiltre = (string) ($filtres['statut'] ?? '');
$typeFiltre = (int) ($filtres['type_document_id'] ?? 0);
$recherche = (string) ($filtres['q'] ?? '');
$dateDebut = (string) ($filtres['date_debut'] ?? '');
$dateFin = (string) ($filtres['date_fin'] ?? '');

$parametresPage = $_GET;
unset($parametresPage['page']);
$queryPage = http_build_query($parametresPage);

$lienPage = static function (int $numero) use ($queryPage): string {
    return url('/admin/historique?' . ($queryPage !== '' ? $queryPage . '&' : '') . 'page=' . $numero);
};
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <h1 class="h4 mb-0">Historique des demandes</h1>
    <span class="text-muted small"><?= (int) $total ?> demande(s) traitée(s)</span>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/historique')) ?>" class="form-row align-items-end">
            <div class="form-group col-md-3 mb-2">
                <label for="q">N° de suivi ou Apogée</label>
                <input type="text" class="form-control form-control-sm" id="q" name="q"
                       value="<?= e($recherche) ?>" placeholder="DEM-… ou 19004567">
            </div>

            <div class="form-group col-md-3 mb-2">
                <label for="type_document_id">Type de document</label>
                <select class="form-control form-control-sm" id="type_document_id" name="type_document_id">
                    <option value="">Tous les types</option>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= (int) $type['id'] ?>" <?= $typeFiltre === (int) $type['id'] ? 'selected' : '' ?>>
                            <?= e($type['libelle']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group col-md-2 mb-2">
                <label for="statut">Statut</label>
                <select class="form-control form-control-sm" id="statut" name="statut">
                    <option value="">Tous</option>
                    <?php foreach ($statuts as $code => $libelle): ?>
                        <option value="<?= e($code) ?>" <?= $statutFiltre === $code ? 'selected' : '' ?>>
                            <?= e($libelle) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group col-md-2 mb-2">
                <label for="date_debut">Du</label>
                <input type="date" class="form-control form-control-sm" id="date_debut" name="date_debut"
                       value="<?= e($dateDebut) ?>">
            </div>

            <div class="form-group col-md-2 mb-2">
                <label for="date_fin">Au</label>
                <input type="date" class="form-control form-control-sm" id="date_fin" name="date_fin"
                       value="<?= e($dateFin) ?>">
            </div>

            <div class="form-group col-12 mb-0">
                <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
                <a href="<?= e(url('/admin/historique')) ?>" class="btn btn-outline-secondary btn-sm ml-2">Réinitialiser</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if ($demandes === []): ?>
            <p class="text-muted p-3 mb-0">Aucune demande traitée ne correspond à ces critères.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                    <tr>
                        <th>N° de suivi</th>
                        <th>Type de document</th>
                        <th>Étudiant</th>
                        <th>Traitée le</th>
                        <th>Statut</th>
                        <th>Motif du refus</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($demandes as $demande): ?>
                        <tr>
                            <td class="text-nowrap"><?= e($demande['numero_suivi']) ?></td>
                            <td><?= e($demande['type_document']) ?></td>
                            <td>
                                <?= e($demande['prenom'] . ' ' . $demande['nom']) ?><br>
                                <span class="small text-muted">
                                    <?= e($demande['email']) ?> &middot; Apogée <?= e($demande['numero_apogee']) ?>
                                </span>
                            </td>
                            <td class="text-nowrap">
                                <?= !empty($demande['date_traitement'])
                                    ? e(date('d/m/Y à H:i', strtotime($demande['date_traitement'])))
                                    : '<span class="text-muted">—</span>' ?>
                            </td>
                            <td>
                                <span class="badge badge-<?= e($classesStatut[$demande['statut']] ?? 'secondary') ?>">
                                    <?= e($statuts[$demande['statut']] ?? $demande['statut']) ?>
                                </span>
                            </td>
                            <td class="small">
                                <?= $demande['motif_refus'] ? nl2br(e($demande['motif_refus'])) : '<span class="text-muted">—</span>' ?>
                            </td>
                            <td class="text-right">
                                <a href="<?= e(url('/admin/demandes/detail')) ?>?id=<?= (int) $demande['id'] ?>"
                                   class="btn btn-outline-primary btn-sm">Ouvrir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (($pages ?? 1) > 1): ?>
    <nav class="mt-3" aria-label="Pagination de l'historique">
        <ul class="pagination pagination-sm justify-content-center mb-0">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e($lienPage(max(1, $page - 1))) ?>">Précédent</a>
            </li>
            <li class="page-item disabled">
                <span class="page-link">Page <?= (int) $page ?> / <?= (int) $pages ?></span>
            </li>
            <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e($lienPage(min($pages, $page + 1))) ?>">Suivant</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>
