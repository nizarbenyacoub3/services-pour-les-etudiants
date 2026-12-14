<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">Réclamation enregistrée</div>
            <div class="card-body">
                <p>Votre réclamation a bien été transmise au service de scolarité.</p>

                <div class="alert alert-success">
                    Référence : <strong><?= e($reference) ?></strong>
                </div>

                <p class="text-muted small">
                    Conservez cette référence. La réponse de l'administration vous sera envoyée par email.
                </p>

                <a href="<?= e(url('/')) ?>" class="btn btn-link btn-sm px-0">Retour à l'accueil</a>
            </div>
        </div>
    </div>
</div>
