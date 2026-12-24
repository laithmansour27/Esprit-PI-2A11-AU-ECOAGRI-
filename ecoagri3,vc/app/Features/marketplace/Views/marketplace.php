<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Marketplace | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/shared/style.css">
  <link rel="stylesheet" href="assets/marketplace/css/marketplace.css">
</head>
<body class="dashboard-body">
  <aside class="sidebar" aria-label="Navigation laterale">
    <a class="brand" href="<?= h(app_url('home')) ?>" aria-label="ECOAGRI accueil"><img src="assets/shared/logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">MON ESPACE</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list" style="flex-direction:column;gap:.25rem;">
        <li><a href="<?= h(app_url('home')) ?>"><span>Accueil</span></a></li>
        <li><a href="<?= h(app_url('dashboard')) ?>"><span>Vue D'ensemble</span></a></li>
        <li><a href="<?= h(app_url('parcelles')) ?>"><span>Parcelles et Cultures</span></a></li>
        <li><a href="<?= h(app_url('irrigation')) ?>"><span>Irrigation</span></a></li>
        <li><a class="active" aria-current="page" href="<?= h(app_url('marketplace')) ?>"><span>Marketplace</span></a></li>
        <li><a href="<?= h(app_url('dechets')) ?>"><span>Dechets Agricoles</span></a></li>
        <li><a href="<?= h(app_url('conseils')) ?>"><span>Conseils et Alertes</span></a></li>
        <li><a href="<?= h(app_url('users')) ?>"><span>utilisateurs</span></a></li>
        <li><a href="<?= h(app_url('equipements')) ?>"><span>Equipements</span></a></li>
        <li><a href="<?= h(app_url('profile')) ?>"><span>Profil</span></a></li>
        <li><form class="logout-form" action="<?= h(app_url('logout')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Se déconnecter</button></form></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Marketplace</span>
      <a class="profile" href="<?= h(app_url('profile')) ?>"><div><strong><?= $user ? h($user['nom']) : 'Utilisateur' ?></strong><small><?= $user ? h(ucfirst($user['role'])) : 'Agriculteur' ?></small></div><span class="avatar"><?= $user ? h(mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8')) : 'U' ?></span></a>
    </header>

    <main class="dashboard-main marketplace-page">
      <div class="marketplace-wrap">
        <div class="mp-header">
          <div class="header-content">
            <div>
              <h1><i class="fas fa-store"></i> Marketplace ECOAGRI</h1>
              <p class="subhead">Achetez et vendez en direct vos produits et ressources agricoles, sans intermédiaire.</p>
            </div>
            <button type="button" class="btn-cart" id="cartBtn">
              <i class="fas fa-shopping-cart"></i> Panier
              <span class="cart-badge" id="cartCount">0</span>
            </button>
          </div>
        </div>

        <!-- Barre de recherche et filtres -->
        <div class="filters-bar">
          <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Rechercher un produit (ex: Blé, Tomates...)">
          </div>
          <div class="filter-group">
            <select id="categoryFilter">
              <option value="Tous">Toutes les catégories</option>
              <option value="Céréales">Céréales</option>
              <option value="Fruits & Légumes">Fruits &amp; Légumes</option>
              <option value="Fourrage">Fourrage</option>
              <option value="Semences">Semences</option>
              <option value="Matériel">Matériel d'occasion</option>
            </select>
            <select id="sortFilter">
              <option value="recent">Plus récents</option>
              <option value="prix-asc">Prix croissant</option>
              <option value="prix-desc">Prix décroissant</option>
            </select>
          </div>
        </div>

        <div class="main-layout">
          <!-- Formulaire de publication (Vendeur) -->
          <aside class="product-aside">
            <div class="card">
              <div class="card-title"><i class="fas fa-plus-circle"></i> Publier une annonce</div>
              <form id="productForm">
                <div class="field">
                  <label for="pTitle">Titre de l'annonce</label>
                  <input type="text" id="pTitle" placeholder="ex: Blé dur de qualité" required>
                </div>
                <div class="field">
                  <label for="pCategory">Catégorie</label>
                  <select id="pCategory" required>
                    <option value="" disabled selected>— Sélectionner —</option>
                    <option value="Céréales">Céréales</option>
                    <option value="Fruits & Légumes">Fruits &amp; Légumes</option>
                    <option value="Fourrage">Fourrage</option>
                    <option value="Semences">Semences</option>
                    <option value="Matériel">Matériel d'occasion</option>
                  </select>
                </div>
                <div class="field-row">
                  <div class="field">
                    <label for="pPrice">Prix (DT)</label>
                    <input type="number" id="pPrice" min="1" placeholder="ex: 120" required>
                  </div>
                  <div class="field">
                    <label for="pUnit">Unité</label>
                    <select id="pUnit" required>
                      <option value="kg">/ kg</option>
                      <option value="tonne">/ tonne</option>
                      <option value="unité">/ unité</option>
                      <option value="lot">/ lot</option>
                    </select>
                  </div>
                </div>
                <div class="field">
                  <label for="pQuantity">Quantité disponible</label>
                  <input type="number" id="pQuantity" min="1" placeholder="ex: 500" required>
                </div>
                <div class="field">
                  <label for="pSeller">Vendeur (Nom / Ferme)</label>
                  <input type="text" id="pSeller" placeholder="ex: Ferme Ben Ali" required>
                </div>
                <div class="field">
                  <label for="pLocation">Localisation</label>
                  <input type="text" id="pLocation" placeholder="ex: Sfax" required>
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-bullhorn"></i> Mettre en vente</button>
              </form>
            </div>
          </aside>

          <!-- Grille de produits (Acheteur) -->
          <div class="products-section">
            <div class="products-header">
              <h2><i class="fas fa-shopping-basket"></i> Produits disponibles</h2>
              <span id="resultsCount" class="results-count">0 résultats</span>
            </div>

            <div id="productsGrid" class="products-grid">
              <!-- Les cartes produits sont injectées par marketplace-shop.js -->
            </div>

            <div id="emptyProducts" class="empty-message" style="display:none;">
              <i class="fas fa-box-open"></i><br>
              Aucun produit ne correspond à votre recherche.
            </div>
          </div>
        </div>

      </div>
    </main>

    <footer class="dashboard-footer">ECOAGRI - Espace agricole</footer>
  </div>

  <!-- Modal panier (hors du shell pour un positionnement fixe correct) -->
  <div id="cartModal" class="modal cart-modal" role="dialog" aria-modal="true" aria-labelledby="cartModalTitle">
    <div class="modal-content">
      <div class="modal-header">
        <h2 id="cartModalTitle"><i class="fas fa-shopping-cart"></i> Votre Panier</h2>
        <button type="button" class="close-btn" id="closeCartBtn" aria-label="Fermer le panier">&times;</button>
      </div>
      <div class="modal-body" id="cartItemsContainer">
        <!-- Injecté via JS -->
      </div>
      <div class="modal-footer">
        <div class="cart-total">Total : <span id="cartTotalPrice">0</span> DT</div>
        <button type="button" class="btn-primary" id="checkoutBtn" style="width:auto;"><i class="fas fa-check"></i> Valider la commande</button>
      </div>
    </div>
  </div>

  <script src="assets/shared/ecoagri-api.js"></script>
  <script src="assets/marketplace/js/marketplace.js"></script>
</body>
</html>
