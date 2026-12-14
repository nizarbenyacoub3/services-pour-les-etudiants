<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">Demande enregistrée</div>
            <div class="card-body">
                <p>Votre demande a bien été transmise au service de scolarité.</p>

                <div class="alert alert-success">
                    Numéro de suivi : <strong><?= e($numeroSuivi) ?></strong>
                </div>

                <p class="text-muted small">Conservez ce numéro pour suivre votre demande.</p>

                <a href="<?= e(url('/demande')) ?>" class="btn btn-outline-primary btn-sm">Nouvelle demande</a>
                <a href="<?= e(url('/')) ?>" class="btn btn-link btn-sm">Retour à l'accueil</a>
            </div>
        </div>
    </div>
</div>
