<div class="jumbotron">
    <h1 class="display-5">Demande de documents administratifs</h1>
    <p class="lead">Attestations, relevés de notes et conventions de stage en ligne.</p>
    <a href="<?= e(url('/demande')) ?>" class="btn btn-primary">Déposer une demande</a>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-file-alt text-muted"></i> Demande</h5>
                <p class="card-text">Déposez une demande de document en quelques étapes.</p>
                <a href="<?= e(url('/demande')) ?>" class="btn btn-outline-primary btn-sm">Commencer</a>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-search text-muted"></i> Suivi</h5>
                <p class="card-text">Consultez l'état de votre demande avec votre numéro de suivi.</p>
                <a href="<?= e(url('/suivi')) ?>" class="btn btn-outline-primary btn-sm">Consulter</a>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-comment-dots text-muted"></i> Réclamation</h5>
                <p class="card-text">Signalez un retard ou contestez un refus.</p>
                <a href="<?= e(url('/reclamation')) ?>" class="btn btn-outline-primary btn-sm">Accéder</a>
            </div>
        </div>
    </div>
</div>
