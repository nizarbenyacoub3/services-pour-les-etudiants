
<?php
$totalDemandes = array_sum($statistiques);

$enAttente = $statistiques['EN_ATTENTE'] ?? 0;
$acceptees = $statistiques['ACCEPTEE'] ?? 0;
$refusees = $statistiques['REFUSEE'] ?? 0;
?>

<div class="dashboard-heading">
    <div>
        <h2>Tableau de bord</h2>
        <p>Vue générale de l'activité des services aux étudiants.</p>
    </div>
    <span class="dashboard-date">
        <i class="far fa-calendar-alt"></i>
        <?= date('d/m/Y') ?>
    </span>
</div>

<!-- Cartes statistiques -->
<div class="row dashboard-stats">

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card stat-total">
            <div class="stat-icon">
                <i class="fas fa-file-alt"></i>
            </div>
            <div>
                <p>Total des demandes</p>
                <h3><?= $totalDemandes ?></h3>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card stat-pending">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div>
                <p>En attente</p>
                <h3><?= $enAttente ?></h3>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card stat-accepted">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div>
                <p>Acceptées</p>
                <h3><?= $acceptees ?></h3>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card stat-refused">
            <div class="stat-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <div>
                <p>Refusées</p>
                <h3><?= $refusees ?></h3>
            </div>
        </div>
    </div>

</div>

<!-- Graphique de répartition -->
<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="dashboard-panel">
            <div class="panel-header">
                <div>
                    <h5>Répartition par type de document</h5>
                    <p>Nombre de demandes enregistrées pour chaque type.</p>
                </div>
                <i class="fas fa-chart-pie"></i>
            </div>

            <div class="chart-container">
                <canvas id="typesChart"></canvas>
            </div>

            <?php if (empty($repartitionTypes)): ?>
                <p class="text-muted text-center mt-3">
                    Aucun type de document disponible.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4 mb-4">
        <div class="dashboard-panel status-panel">
            <div class="panel-header">
                <div>
                    <h5>État des demandes</h5>
                    <p>Répartition par statut.</p>
                </div>
                <i class="fas fa-chart-bar"></i>
            </div>

            <div class="status-line">
                <div class="status-line-info">
                    <span>En attente</span>
                    <strong><?= $enAttente ?></strong>
                </div>
                <div class="progress">
                    <div class="progress-bar bg-warning"
                         style="width: <?= $totalDemandes > 0 ? ($enAttente / $totalDemandes) * 100 : 0 ?>%">
                    </div>
                </div>
            </div>

            <div class="status-line">
                <div class="status-line-info">
                    <span>Acceptées</span>
                    <strong><?= $acceptees ?></strong>
                </div>
                <div class="progress">
                    <div class="progress-bar bg-success"
                         style="width: <?= $totalDemandes > 0 ? ($acceptees / $totalDemandes) * 100 : 0 ?>%">
                    </div>
                </div>
            </div>

            <div class="status-line">
                <div class="status-line-info">
                    <span>Refusées</span>
                    <strong><?= $refusees ?></strong>
                </div>
                <div class="progress">
                    <div class="progress-bar bg-danger"
                         style="width: <?= $totalDemandes > 0 ? ($refusees / $totalDemandes) * 100 : 0 ?>%">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Données destinées au graphique -->
<script>
    window.dashboardTypes = <?= json_encode(
        $repartitionTypes,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
    ) ?>;
</script>
