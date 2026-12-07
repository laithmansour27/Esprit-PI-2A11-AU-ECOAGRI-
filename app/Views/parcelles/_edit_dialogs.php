<?php /* Vue partielle : fenêtres de modification (Front Office et Back Office). Variables : $typesSol, $statuts */ ?>
<dialog id="editParcelleDialog" class="parcelles-dialog" aria-labelledby="editParcelleTitle">
  <form id="editParcelleForm" novalidate>
    <h2 id="editParcelleTitle"><i class="fas fa-pen"></i> Modifier la parcelle</h2>
    <input type="hidden" name="id">
    <div class="field">
      <label for="epNom">Nom de la parcelle</label>
      <input type="text" id="epNom" name="nom" maxlength="100">
    </div>
    <div class="field-row">
      <div class="field">
        <label for="epSurface">Surface (ha)</label>
        <input type="number" id="epSurface" name="surface" step="0.01">
      </div>
      <div class="field">
        <label for="epSol">Type de sol</label>
        <select id="epSol" name="sol">
          <option value="">— Sélectionner —</option>
          <?php foreach ($typesSol as $sol): ?>
            <option value="<?= h($sol) ?>"><?= h($sol) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="field">
      <label for="epLoc">Localisation / GPS</label>
      <input type="text" id="epLoc" name="localisation" maxlength="255">
    </div>
    <div class="field">
      <label for="epAgri">Nom de l'agriculteur</label>
      <input type="text" id="epAgri" name="agriculteur" maxlength="100">
    </div>
    <div class="field">
      <label for="epPhoto">Photo du terrain <span class="optional">(facultatif)</span></label>
      <label class="photo-drop" for="epPhoto">
        <img class="photo-preview" alt="" hidden>
        <span class="photo-drop-text"><i class="fas fa-camera"></i> Changer la photo<small>JPG, PNG ou WebP · 2 Mo max</small></span>
      </label>
      <input type="file" id="epPhoto" name="photo" class="photo-input" accept="image/jpeg,image/png,image/webp">
      <label class="photo-remove" hidden><input type="checkbox" name="photoRemove" value="1"> Retirer la photo actuelle</label>
    </div>
    <div class="dialog-actions">
      <button type="button" class="btn-secondary" data-close-dialog>Annuler</button>
      <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
    </div>
  </form>
</dialog>

<dialog id="editCultureDialog" class="parcelles-dialog" aria-labelledby="editCultureTitle">
  <form id="editCultureForm" novalidate>
    <h2 id="editCultureTitle"><i class="fas fa-pen"></i> Modifier la culture</h2>
    <input type="hidden" name="id">
    <div class="field">
      <label for="ecNom">Nom de la culture</label>
      <input type="text" id="ecNom" name="nom" maxlength="100">
    </div>
    <div class="field-row">
      <div class="field">
        <label for="ecDateSemis">Date de semis</label>
        <input type="date" id="ecDateSemis" name="dateSemis">
      </div>
      <div class="field">
        <label for="ecDateRecolte">Récolte prévue</label>
        <input type="date" id="ecDateRecolte" name="dateRecolte">
      </div>
    </div>
    <div class="field">
      <label for="ecStatut">Statut de la culture</label>
      <select id="ecStatut" name="statut">
        <?php foreach ($statuts as $statut): ?>
          <option value="<?= h($statut) ?>"><?= h($statut) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="dialog-actions">
      <button type="button" class="btn-secondary" data-close-dialog>Annuler</button>
      <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
    </div>
  </form>
</dialog>
