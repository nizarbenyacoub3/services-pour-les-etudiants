<?php
$classesStatut = [
    'EN_ATTENTE' => 'warning',
    'EN_COURS'   => 'info',
    'TRAITEE'    => 'success',
];
$totalGeneral = array_sum($totaux);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Réclamations</h1>
</div>

<ul class="nav nav-pills mb-3">
    <li class="nav-item">
        <a class="nav-link<?= $statutFiltre === null ? ' active' : '' ?>" href="<?= e(url('/admin/reclamations')) ?>">
            Toutes <span class="badge badge-light"><?= (int) $totalGeneral ?></span>
        </a>
    </li>
    <?php foreach ($statuts as $code => $libelle): ?>
        <li class="nav-item">
            <a class="nav-link<?= $statutFiltre === $code ? ' active' : '' ?>"
               href="<?= e(url('/admin/reclamations')) ?>?statut=<?= e($code) ?>">
                <?= e($libelle) ?> <span class="badge badge-light"><?= (int) ($totaux[$code] ?? 0) ?></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="card">
    <div class="card-body p-0">
        <?php if ($reclamations === []): ?>
            <p class="text-muted p-3 mb-0">Aucune réclamation.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                    <tr>
                        <th>Référence</th>
                        <th>Date</th>
                        <th>Étudiant</th>
                        <th>Motif</th>
                        <th>Demande</th>
                        <th>Statut</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($reclamations as $reclamation): ?>
                        <tr>
                            <td class="text-nowrap"><?= e($reclamation['reference']) ?></td>
                            <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($reclamation['date_depot']))) ?></td>
                            <td>
                                <?= e($reclamation['prenom'] . ' ' . $reclamation['nom']) ?><br>
                                <span class="small text-muted"><?= e($reclamation['email']) ?></span>
                            </td>
                            <td><?= e($motifs[$reclamation['motif']] ?? $reclamation['motif']) ?></td>
                            <td class="text-nowrap"><?= $reclamation['numero_suivi'] ? e($reclamation['numero_suivi']) : '<span class="text-muted">—</span>' ?></td>
                            <td>
                                <span class="badge badge-<?= e($classesStatut[$reclamation['statut']] ?? 'secondary') ?>">
                                    <?= e($statuts[$reclamation['statut']] ?? $reclamation['statut']) ?>
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="<?= e(url('/admin/reclamations/detail')) ?>?id=<?= (int) $reclamation['id'] ?>"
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
