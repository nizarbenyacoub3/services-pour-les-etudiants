<?php
$typeSelectionne = (int) old('type_document_id', (string) ($types[0]['id'] ?? 0));
?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Demande de document</div>
            <div class="card-body">
                <form method="post" action="<?= e(url('/demande/enregistrer')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <h6 class="mb-3">Identification de l'étudiant</h6>

                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label for="email">Adresse email universitaire</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e(old('email')) ?>" required>
                            <small class="form-text text-muted">prenom.nom@etu.uae.ac.ma</small>
                        </div>

                        <div class="form-group col-md-3">
                            <label for="numero_apogee">Numéro Apogée</label>
                            <input type="text" class="form-control" id="numero_apogee" name="numero_apogee"
                                   value="<?= e(old('numero_apogee')) ?>" maxlength="8" required>
                            <small class="form-text text-muted">8 chiffres</small>
                        </div>

                        <div class="form-group col-md-4">
                            <label for="cin">CIN</label>
                            <input type="text" class="form-control" id="cin" name="cin"
                                   value="<?= e(old('cin')) ?>" maxlength="8" required>
                            <small class="form-text text-muted">Ex. AB123456</small>
                        </div>
                    </div>

                    <hr>

                    <h6 class="mb-3">Choix du document</h6>

                    <?php foreach ($types as $type): ?>
                        <div class="custom-control custom-radio mb-2">
                            <input type="radio" class="custom-control-input" id="type_<?= (int) $type['id'] ?>"
                                   name="type_document_id" value="<?= (int) $type['id'] ?>"
                                   data-code="<?= e($type['code']) ?>"
                                   <?= (int) $type['id'] === $typeSelectionne ? 'checked' : '' ?> required>
                            <label class="custom-control-label" for="type_<?= (int) $type['id'] ?>">
                                <?= e($type['libelle']) ?>
                            </label>
                        </div>
                    <?php endforeach; ?>

                    <?php foreach ($types as $type): ?>
                        <div class="champs-type" data-code="<?= e($type['code']) ?>">
                            <h6 class="mt-3">Informations complémentaires</h6>

                            <?php foreach ($champsParType[$type['code']] ?? [] as $champ): ?>
                                <?php
                                $identifiant = 'champ_' . $type['code'] . '_' . $champ['nom'];
                                $nomChamp = 'champs[' . $type['code'] . '][' . $champ['nom'] . ']';
                                $valeur = old_champ($type['code'], $champ['nom']);
                                ?>
                                <div class="form-group">
                                    <label for="<?= e($identifiant) ?>"><?= e($champ['libelle']) ?></label>

                                    <?php if ($champ['type'] === 'select'): ?>
                                        <select class="form-control" id="<?= e($identifiant) ?>"
                                                name="<?= e($nomChamp) ?>"<?= $champ['requis'] ? ' required' : '' ?>>
                                            <option value="">-- Choisir --</option>
                                            <?php foreach ($champ['options'] ?? [] as $valeurOption => $libelle): ?>
                                                <option value="<?= e($valeurOption) ?>"
                                                    <?= $valeur === $valeurOption ? 'selected' : '' ?>>
                                                    <?= e($libelle) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <input type="<?= e($champ['type']) ?>" class="form-control"
                                               id="<?= e($identifiant) ?>" name="<?= e($nomChamp) ?>"
                                               value="<?= e($valeur) ?>"
                                               <?= isset($champ['placeholder']) ? 'placeholder="' . e($champ['placeholder']) . '"' : '' ?>
                                               <?= isset($champ['min']) ? 'min="' . e($champ['min']) . '"' : '' ?>
                                               <?= isset($champ['max']) ? 'max="' . e($champ['max']) . '"' : '' ?>
                                               <?= isset($champ['step']) ? 'step="' . e($champ['step']) . '"' : '' ?>
                                               <?= $champ['requis'] ? ' required' : '' ?>>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                    <button type="submit" class="btn btn-primary mt-2">Envoyer la demande</button>
                    <a href="<?= e(url('/')) ?>" class="btn btn-link mt-2">Annuler</a>
                </form>
            </div>
        </div>
    </div>
</div>
