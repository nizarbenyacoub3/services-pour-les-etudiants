<?php
$classesStatut = [
    'EN_ATTENTE' => 'warning',
    'ACCEPTEE'   => 'success',
    'REFUSEE'    => 'danger',
];

$statutFiltre = (string) ($filtres['statut'] ?? '');
$typeFiltre = (int) ($filtres['type_document_id'] ?? 0);

$parametresPage = $_GET;
unset($parametresPage['page']);
$queryPage = http_build_query($parametresPage);

$lienPage = static function (int $numero) use ($queryPage): string {
    return url('/admin/demandes?' . ($queryPage !== '' ? $queryPage . '&' : '') . 'page=' . $numero);
};
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <h1 class="h4 mb-0">Demandes</h1>
    <span class="text-muted small"><?= (int) $total ?> demande(s) au total</span>
</div>

<form method="get" action="<?= e(url('/admin/demandes')) ?>" class="form-inline mb-3">
    <label class="mr-2" for="type_document_id">Type</label>
    <select class="form-control form-control-sm mr-3 mb-1" id="type_document_id" name="type_document_id">
        <option value="">Tous les types</option>
        <?php foreach ($types as $type): ?>
            <option value="<?= (int) $type['id'] ?>" <?= $typeFiltre === (int) $type['id'] ? 'selected' : '' ?>>
                <?= e($type['libelle']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label class="mr-2" for="statut">Statut</label>
    <select class="form-control form-control-sm mr-3 mb-1" id="statut" name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach ($statuts as $code => $libelle): ?>
            <option value="<?= e($code) ?>" <?= $statutFiltre === $code ? 'selected' : '' ?>>
                <?= e($libelle) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-primary btn-sm mb-1">Filtrer</button>
    <a href="<?= e(url('/admin/demandes')) ?>" class="btn btn-outline-secondary btn-sm mb-1 ml-2">Réinitialiser</a>
</form>

<div class="card">
    <div class="card-body p-0">
        <?php if ($demandes === []): ?>
            <p class="text-muted p-3 mb-0">Aucune demande ne correspond à ces critères.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                    <tr>
                        <th>N° de suivi</th>
                        <th>Type de document</th>
                        <th>Étudiant</th>
                        <th>Date de soumission</th>
                        <th>Statut</th>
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
                                <span class="small text-muted"><?= e($demande['email']) ?></span>
                            </td>
                            <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($demande['date_soumission']))) ?></td>
                            <td>
                                <span class="badge badge-<?= e($classesStatut[$demande['statut']] ?? 'secondary') ?>">
                                    <?= e($statuts[$demande['statut']] ?? $demande['statut']) ?>
                                </span>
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
    <nav class="mt-3" aria-label="Pagination des demandes">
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
