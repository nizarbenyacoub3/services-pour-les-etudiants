<?php
$typeSelectionne = (int) old('type_document_id', (string) ($types[0]['id'] ?? 0));
?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="text-muted small">
                <?= e($etudiant['prenom'] . ' ' . $etudiant['nom']) ?>
                &middot; <?= e($etudiant['email']) ?>
            </div>
            <a href="<?= e(url('/demande/annuler')) ?>" class="small">Changer d'étudiant</a>
        </div>

        <div class="card">
            <div class="card-header">Choix du document</div>
            <div class="card-body">
                <form method="post" action="<?= e(url('/demande/enregistrer')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <p class="font-weight-bold mb-2">Type de document</p>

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

                    <button type="submit" class="btn btn-primary">Envoyer la demande</button>
                    <a href="<?= e(url('/')) ?>" class="btn btn-link">Annuler</a>
                </form>
            </div>
        </div>
    </div>
</div>
