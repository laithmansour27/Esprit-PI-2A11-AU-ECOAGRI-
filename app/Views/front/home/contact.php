<?php
  $currentUser = Auth::user();
  $csrfToken = Session::csrfToken();
?>
<section class="container section">
  <div class="section-heading section-heading-spaced">
    <div>
      <div class="eyebrow"><span class="status-dot"></span> CONTACT & ASSISTANCE ECOAGRI</div>
      <h1>Parlons de votre exploitation ou de vos annonces.</h1>
    </div>
    <a class="button small secondary" href="<?= e(url('/marketplace')) ?>">Retour à la Marketplace ↗</a>
  </div>

  <div class="product-detail-page-grid">
    <div class="panel detail-info-panel">
      <h3>Envoyer un message à l’équipe ECOAGRI</h3>
      <p class="muted">Une question sur la vérification d’un compte vendeur, une commande, une enchère ou la publication de vos récoltes ? Écrivez-nous directement.</p>

      <form method="post" action="<?= e(url('/contact')) ?>" class="detail-action-form">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">

        <div class="form-grid-2">
          <label>
            Nom complet *
            <input type="text" name="nom" required minlength="2" maxlength="100" value="<?= e($old['nom'] ?? ($currentUser['nom'] ?? '')) ?>" placeholder="Ex: Mohamed Ben Ali">
          </label>
          <label>
            Adresse e-mail *
            <input type="email" name="email" required maxlength="150" value="<?= e($old['email'] ?? ($currentUser['email'] ?? '')) ?>" placeholder="vous@exemple.tn">
          </label>
        </div>

        <label>
          Sujet de votre demande *
          <input type="text" name="sujet" required minlength="3" maxlength="150" value="<?= e($old['sujet'] ?? '') ?>" placeholder="Ex: Vérification compte producteur / Assistance commande">
        </label>

        <label>
          Message *
          <textarea name="message" rows="5" required minlength="10" maxlength="2000" placeholder="Décrivez votre besoin avec précision..."><?= e($old['message'] ?? '') ?></textarea>
        </label>

        <button type="submit" class="button">Envoyer mon message ↗</button>
      </form>
    </div>

    <div class="panel detail-info-panel">
      <h3>Coordonnées directes</h3>
      <table class="product-specs-table">
        <tbody>
          <tr><td>E-mail support</td><td><a href="mailto:contact@ecoagri.tn">contact@ecoagri.tn</a></td></tr>
          <tr><td>Téléphone</td><td><a href="tel:+21671200300">+216 71 200 300</a></td></tr>
          <tr><td>Couverture</td><td>24 Gouvernorats · Tunisie</td></tr>
          <tr><td>Horaires</td><td>Lun – Sam · 08h30 – 18h00</td></tr>
        </tbody>
      </table>
      <p class="info-callout-box">
        ℹ️ Les messages soumis via ce formulaire sont transmis directement aux administrateurs de la plateforme via le centre de notifications ECOAGRI.
      </p>
    </div>
  </div>
</section>
