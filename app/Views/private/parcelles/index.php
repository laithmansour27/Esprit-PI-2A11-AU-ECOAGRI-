<?php /* View agriculteur : gestion de ses parcelles et cultures. Variables : $user, $typesSol, $statuts */ ?>
<?= parcelles_icons() ?>
<div class="parcelles-page">
      <div class="parcelles-wrap">
        <header class="parcelles-header">
          <div>
            <h1><i class="fas fa-map-marked-alt"></i> Mes parcelles</h1>
            <p class="subhead">Créez, consultez et modifiez vos parcelles, et suivez leurs cultures.</p>
          </div>
        </header>

        <div class="stats-grid">
          <div class="stat-card">
            <div class="number" id="totalParcelles">0</div>
            <div class="label"><i class="fas fa-layer-group"></i> Parcelles</div>
          </div>
          <div class="stat-card">
            <div class="number" id="totalSurface">0</div>
            <div class="label"><i class="fas fa-ruler-combined"></i> Hectares (ha)</div>
          </div>
          <div class="stat-card">
            <div class="number" id="totalCultures">0</div>
            <div class="label"><i class="fas fa-seedling"></i> Cultures en cours</div>
          </div>
        </div>

        <div class="modules-grid">
          <section class="card">
            <div class="card-title"><i class="fas fa-plus-circle"></i> Nouvelle parcelle</div>
            <form id="parcelleForm" novalidate>
              <div class="field">
                <label for="pNom">Nom de la parcelle</label>
                <input type="text" id="pNom" name="nom" maxlength="100" placeholder="ex: Parcelle Nord">
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="pSurface">Surface (ha)</label>
                  <input type="number" id="pSurface" name="surface" step="0.01" placeholder="ex: 2.5">
                </div>
                <div class="field">
                  <label for="pSol">Type de sol</label>
                  <select id="pSol" name="sol">
                    <option value="">— Sélectionner —</option>
                    <?php foreach ($typesSol as $sol): ?>
                      <option value="<?= h($sol) ?>"><?= h($sol) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div class="field">
                <label for="pLoc">Localisation / GPS</label>
                <input type="text" id="pLoc" name="localisation" maxlength="150" placeholder="ex: Secteur A, Route de Sfax">
              </div>
              <div class="field">
                <label for="pAgri">Nom de l'agriculteur</label>
                <input type="text" id="pAgri" name="agriculteur" maxlength="100" placeholder="ex: Ahmed Ben Ali" value="<?= h($user['nom']) ?>">
              </div>
              <div class="field">
                <label for="pPhoto">Photo du terrain <span class="optional">(facultatif)</span></label>
                <label class="photo-drop" for="pPhoto">
                  <img class="photo-preview" alt="" hidden>
                  <span class="photo-drop-text"><i class="fas fa-camera"></i> Choisir une photo<small>JPG, PNG ou WebP · 2 Mo max</small></span>
                </label>
                <input type="file" id="pPhoto" name="photo" class="photo-input" accept="image/jpeg,image/png,image/webp">
              </div>
              <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Enregistrer la parcelle</button>
            </form>
          </section>

          <section class="card">
            <div class="card-title"><i class="fas fa-seedling"></i> Ajouter une culture</div>
            <form id="cultureForm" novalidate>
              <div class="field">
                <label for="cParcelle">Parcelle concernée</label>
                <select id="cParcelle" name="parcelleId">
                  <option value="">— Sélectionner une parcelle —</option>
                </select>
              </div>
              <div class="field">
                <label for="cNom">Nom de la culture</label>
                <input type="text" id="cNom" name="nom" maxlength="100" placeholder="ex: Blé dur, Tomates">
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="cDateSemis">Date de semis</label>
                  <input type="date" id="cDateSemis" name="dateSemis">
                </div>
                <div class="field">
                  <label for="cDateRecolte">Récolte prévue</label>
                  <input type="date" id="cDateRecolte" name="dateRecolte">
                </div>
              </div>
              <div class="field">
                <label for="cStatut">Statut de la culture</label>
                <select id="cStatut" name="statut">
                  <?php foreach ($statuts as $statut): ?>
                    <option value="<?= h($statut) ?>"><?= h($statut) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <button type="submit" class="btn-primary"><i class="fas fa-plus"></i> Ajouter la culture</button>
            </form>
          </section>
        </div>

        <section class="card table-card">
          <div class="card-title"><i class="fas fa-list"></i> Registre de mes parcelles et cultures</div>
          <div id="parcellesContainer" class="parcelles-container" aria-live="polite"></div>
          <div id="emptyState" class="empty-message" hidden>
            <i class="fas fa-map"></i><br>
            Aucune parcelle enregistrée. Commencez par en créer une.
          </div>
        </section>
      </div>

      <?php require __DIR__ . '/_edit_dialogs.php'; ?>

      <!-- Agrandissement de l'image 3D d'une culture (la barre latérale reste visible) -->
      <dialog class="culture-zoom" id="cultureZoom" aria-labelledby="cultureZoomTitle">
        <button type="button" class="culture-zoom-close" data-zoom-close aria-label="Fermer l'image"><i class="fas fa-times"></i></button>
        <figure class="culture-zoom-figure">
          <img src="data:," alt="">
          <figcaption><strong id="cultureZoomTitle"></strong><span></span></figcaption>
        </figure>
      </dialog>
</div>
<?= parcelles_js_config() ?>
