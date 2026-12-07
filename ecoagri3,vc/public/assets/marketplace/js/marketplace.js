(function () {
  // --- Clés de stockage ---
  const KEY_PRODUCTS = 'ecoagri_marketplace_products';
  const KEY_CART = 'ecoagri_marketplace_cart';

  let products = [];
  let cart = [];

  // --- Éléments DOM ---
  const productForm = document.getElementById('productForm');
  const productsGrid = document.getElementById('productsGrid');
  const emptyProducts = document.getElementById('emptyProducts');
  const resultsCount = document.getElementById('resultsCount');

  const searchInput = document.getElementById('searchInput');
  const categoryFilter = document.getElementById('categoryFilter');
  const sortFilter = document.getElementById('sortFilter');

  // Panier UI
  const cartBtn = document.getElementById('cartBtn');
  const cartModal = document.getElementById('cartModal');
  const closeCartBtn = document.getElementById('closeCartBtn');
  const cartCount = document.getElementById('cartCount');
  const cartItemsContainer = document.getElementById('cartItemsContainer');
  const cartTotalPrice = document.getElementById('cartTotalPrice');
  const checkoutBtn = document.getElementById('checkoutBtn');

  // --- Initialisation ---
  async function init() {
    await loadData();
    renderProducts();
    updateCartUI();

    // Événements de filtrage
    searchInput.addEventListener('input', renderProducts);
    categoryFilter.addEventListener('change', renderProducts);
    sortFilter.addEventListener('change', renderProducts);

    // Événements Panier
    cartBtn.addEventListener('click', () => {
      renderCartModal();
      cartModal.classList.add('active');
    });
    closeCartBtn.addEventListener('click', () => {
      cartModal.classList.remove('active');
    });
    cartModal.addEventListener('click', (e) => {
      if (e.target === cartModal) cartModal.classList.remove('active');
    });
    checkoutBtn.addEventListener('click', async () => {
      if (cart.length === 0) return alert("Votre panier est vide.");

      const profileName = document.querySelector('.dashboard-header .profile strong');
      let buyer = profileName ? profileName.textContent.trim() : '';
      if (!buyer || buyer === 'Utilisateur') {
        buyer = prompt('Votre nom pour la commande :') || '';
      }

      const items = cart.map(function (item) {
        return { id: item.productId, qty: item.qty };
      });
      try {
        await EcoApi.order({ items: items, buyer: buyer });
      } catch (_) {
        /* mode hors ligne : la commande reste locale */
      }
      alert("Commande validée ! Le vendeur vous contactera pour la livraison.");
      cart = [];
      saveData();
      updateCartUI();
      cartModal.classList.remove('active');
    });
  }

  // --- Gestion des données : MySQL d'abord, localStorage en repli ---
  async function loadData() {
    try {
      const state = await EcoApi.state();
      products = state.products || [];
    } catch (_) {
      const storedProducts = localStorage.getItem(KEY_PRODUCTS);
      if (storedProducts) {
        try { products = JSON.parse(storedProducts); } catch (e) { products = []; }
      } else {
        // Données de démo uniquement en mode hors ligne
        products = [
          { id: 'P1', title: 'Blé dur de qualité', category: 'Céréales', price: 120, unit: 'tonne', quantity: 50, seller: 'Ferme Ben Ali', location: 'Sfax', date: Date.now() - 10000 },
          { id: 'P2', title: 'Tomates fraîches', category: 'Fruits & Légumes', price: 2.5, unit: 'kg', quantity: 200, seller: 'Coopérative Verte', location: 'Nabeul', date: Date.now() - 50000 },
          { id: 'P3', title: 'Foin de luzerne', category: 'Fourrage', price: 15, unit: 'lot', quantity: 30, seller: 'Élevage du Sud', location: 'Gabès', date: Date.now() - 20000 }
        ];
      }
    }

    const storedCart = localStorage.getItem(KEY_CART);
    try { cart = storedCart ? JSON.parse(storedCart) : []; } catch (e) { cart = []; }
    saveData();
  }

  function saveData() {
    localStorage.setItem(KEY_PRODUCTS, JSON.stringify(products));
    localStorage.setItem(KEY_CART, JSON.stringify(cart));
  }

  // --- Rendu : Produits ---
  function renderProducts() {
    const searchTerm = searchInput.value.toLowerCase();
    const cat = categoryFilter.value;
    const sort = sortFilter.value;

    let filtered = products.filter(p => {
      const matchSearch = p.title.toLowerCase().includes(searchTerm) || p.seller.toLowerCase().includes(searchTerm);
      const matchCat = cat === 'Tous' || p.category === cat;
      return matchSearch && matchCat;
    });

    // Tri
    if (sort === 'recent') filtered.sort((a, b) => b.date - a.date);
    if (sort === 'prix-asc') filtered.sort((a, b) => a.price - b.price);
    if (sort === 'prix-desc') filtered.sort((a, b) => b.price - a.price);

    resultsCount.textContent = `${filtered.length} résultat(s)`;

    if (filtered.length === 0) {
      productsGrid.innerHTML = '';
      emptyProducts.style.display = 'block';
      return;
    }
    emptyProducts.style.display = 'none';

    productsGrid.innerHTML = '';
    filtered.forEach(p => {
      // Icône selon catégorie
      let icon = 'fa-box';
      if (p.category === 'Céréales') icon = 'fa-wheat-awn';
      if (p.category === 'Fruits & Légumes') icon = 'fa-apple-whole';
      if (p.category === 'Fourrage') icon = 'fa-leaf';
      if (p.category === 'Semences') icon = 'fa-seedling';
      if (p.category === 'Matériel') icon = 'fa-tractor';

      const card = document.createElement('div');
      card.className = 'product-card';
      card.innerHTML = `
        <div class="product-img-placeholder">
          <i class="fas ${icon}"></i>
          <span class="product-category-badge">${p.category}</span>
        </div>
        <div class="product-info">
          <div class="product-title">${p.title}</div>
          <div class="product-seller"><i class="fas fa-user-circle"></i> ${p.seller} - ${p.location}</div>

          <div class="product-details">
            <div class="product-price">${p.price} <small>DT ${p.unit}</small></div>
            <div class="product-stock">Stock: ${p.quantity}</div>
          </div>

          <button type="button" class="btn-add-cart" onclick="addToCart('${p.id}')">
            <i class="fas fa-cart-plus"></i> Ajouter au panier
          </button>
        </div>
      `;
      productsGrid.appendChild(card);
    });
  }

  // --- Soumission du formulaire de vente ---
  productForm.addEventListener('submit', async (e) => {
    e.preventDefault();

    const payload = {
      title: document.getElementById('pTitle').value.trim(),
      category: document.getElementById('pCategory').value,
      price: parseFloat(document.getElementById('pPrice').value),
      unit: document.getElementById('pUnit').value,
      quantity: parseInt(document.getElementById('pQuantity').value),
      seller: document.getElementById('pSeller').value.trim(),
      location: document.getElementById('pLocation').value.trim(),
      date: Date.now()
    };

    let newProduct;
    try {
      newProduct = await EcoApi.create('products', payload);
    } catch (_) {
      newProduct = Object.assign({ id: 'PRD-' + Date.now() }, payload);
    }
    products.push(newProduct);
    saveData();
    renderProducts();
    productForm.reset();

    showToast("Annonce publiée avec succès !");
  });

  // --- Gestion du Panier ---
  window.addToCart = function(id) {
    const product = products.find(p => p.id === id);
    if (!product) return;

    const existing = cart.find(item => item.productId === id);
    if (existing) {
      if (existing.qty >= product.quantity) {
        alert("Vous avez atteint la quantité maximale disponible pour ce produit.");
        return;
      }
      existing.qty++;
    } else {
      cart.push({ productId: id, qty: 1 });
    }

    saveData();
    updateCartUI();
    showToast(`${product.title} ajouté au panier !`);
  };

  window.removeFromCart = function(productId) {
    cart = cart.filter(item => item.productId !== productId);
    saveData();
    updateCartUI();
    renderCartModal();
  };

  function updateCartUI() {
    const totalItems = cart.reduce((sum, item) => sum + item.qty, 0);
    cartCount.textContent = totalItems;

    // Mettre à jour le total dans le modal
    let totalPrice = 0;
    cart.forEach(item => {
      const prod = products.find(p => p.id === item.productId);
      if (prod) totalPrice += (prod.price * item.qty);
    });
    cartTotalPrice.textContent = totalPrice.toFixed(2);
  }

  function renderCartModal() {
    if (cart.length === 0) {
      cartItemsContainer.innerHTML = '<p style="text-align:center; color:#6b8f6b; padding:1rem;">Votre panier est vide.</p>';
      cartTotalPrice.textContent = '0';
      return;
    }

    let html = '';
    let totalPrice = 0;

    cart.forEach(item => {
      const prod = products.find(p => p.id === item.productId);
      if (!prod) return;

      const subTotal = prod.price * item.qty;
      totalPrice += subTotal;

      html += `
        <div class="cart-item">
          <div class="cart-item-info">
            <h4>${prod.title} (x${item.qty})</h4>
            <p>${prod.price} DT ${prod.unit}</p>
          </div>
          <div style="display:flex; align-items:center; gap:1rem;">
            <span class="cart-item-price">${subTotal.toFixed(2)} DT</span>
            <button type="button" class="btn-remove-cart" onclick="removeFromCart('${prod.id}')"><i class="fas fa-trash-alt"></i></button>
          </div>
        </div>
      `;
    });

    cartItemsContainer.innerHTML = html;
    cartTotalPrice.textContent = totalPrice.toFixed(2);
  }

  // --- Utilitaires ---
  function showToast(msg) {
    const toast = document.createElement('div');
    toast.style.cssText = `
      position: fixed; bottom: 2rem; right: 2rem;
      background: #2e6b2e; color: white; padding: 1rem 1.5rem;
      border-radius: 1rem; font-weight: 500; z-index: 3000;
      box-shadow: 0 10px 25px -8px rgba(0,0,0,0.3);
      display: flex; gap: 0.6rem; align-items: center;
    `;
    toast.innerHTML = `<i class="fas fa-check-circle"></i> ${msg}`;
    document.body.appendChild(toast);
    setTimeout(() => {
      toast.style.transition = 'opacity 0.4s, transform 0.4s';
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(120%)';
      setTimeout(() => toast.remove(), 400);
    }, 2500);
  }

  // Lancer
  init();
})();
