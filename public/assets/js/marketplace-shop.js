(() => {
  'use strict';

  const cartKey = 'ecoagri_marketplace_cart_v2';
  const cartButton = document.getElementById('cartBtn');
  const cartModal = document.getElementById('cartModal');
  const closeCartButton = document.getElementById('closeCartBtn');
  const cartCount = document.getElementById('cartCount');
  const cartItemsContainer = document.getElementById('cartItemsContainer');
  const cartTotal = document.getElementById('cartTotalPrice');
  const checkoutForm = document.getElementById('checkoutForm');
  const cartPayload = document.getElementById('cartItemsPayload');
  const deliveryMode = document.getElementById('cartDeliveryMode');
  const deliveryAddress = document.getElementById('cartDeliveryAddress');
  const addressField = document.getElementById('cartAddressField');

  if (!cartButton || !cartModal || !cartItemsContainer || !cartCount || !cartTotal) return;

  const money = value => `${Number(value || 0).toFixed(2).replace('.', ',')}`;
  let cart = [];
  try {
    const stored = JSON.parse(localStorage.getItem(cartKey) || '[]');
    if (Array.isArray(stored)) {
      cart = stored.filter(item =>
        item && /^\d+$/.test(String(item.productId)) &&
        Number.isFinite(Number(item.quantity)) && Number(item.quantity) > 0
      ).map(item => ({
        productId: String(item.productId),
        title: String(item.title || 'Produit'),
        price: Math.max(0, Number(item.price) || 0),
        unit: String(item.unit || 'unité'),
        stock: Math.max(0, Number(item.stock) || 0),
        minQuantity: Math.max(0.01, Number(item.minQuantity) || 1),
        quantity: Number(item.quantity),
      }));
    }
  } catch {
    cart = [];
  }

  const saveCart = () => {
    localStorage.setItem(cartKey, JSON.stringify(cart));
  };

  const setModalOpen = open => {
    cartModal.classList.toggle('active', open);
    cartModal.setAttribute('aria-hidden', String(!open));
    cartButton.setAttribute('aria-expanded', String(open));
  };

  const addText = (parent, tagName, className, text) => {
    const element = document.createElement(tagName);
    if (className) element.className = className;
    element.textContent = text;
    parent.appendChild(element);
    return element;
  };

  const renderCart = () => {
    const count = cart.reduce((total, item) => total + item.quantity, 0);
    cartCount.textContent = Number.isInteger(count) ? String(count) : count.toFixed(2);
    cartItemsContainer.replaceChildren();

    let totalPrice = 0;
    cart.forEach(item => {
      const subtotal = item.price * item.quantity;
      totalPrice += subtotal;

      const row = document.createElement('div');
      row.className = 'cart-item';
      const info = document.createElement('div');
      info.className = 'cart-item-info';
      addText(info, 'h4', '', item.title);
      addText(info, 'p', '', `${money(item.price)} DT / ${item.unit} · Quantité : ${item.quantity}`);
      row.appendChild(info);

      const controls = document.createElement('div');
      controls.className = 'cart-item-controls';
      const subtotalLabel = addText(controls, 'span', 'cart-item-price', `${money(subtotal)} DT`);
      subtotalLabel.setAttribute('aria-label', 'Sous-total');

      const decrease = addText(controls, 'button', 'btn-quantity', '−');
      decrease.type = 'button';
      decrease.dataset.cartAction = 'decrease';
      decrease.dataset.productId = item.productId;
      decrease.disabled = item.quantity <= item.minQuantity;
      decrease.setAttribute('aria-label', `Réduire la quantité de ${item.title}`);

      const increase = addText(controls, 'button', 'btn-quantity', '+');
      increase.type = 'button';
      increase.dataset.cartAction = 'increase';
      increase.dataset.productId = item.productId;
      increase.disabled = item.quantity + 1 > item.stock;
      increase.setAttribute('aria-label', `Augmenter la quantité de ${item.title}`);

      const remove = addText(controls, 'button', 'btn-remove-cart', '×');
      remove.type = 'button';
      remove.dataset.cartAction = 'remove';
      remove.dataset.productId = item.productId;
      remove.setAttribute('aria-label', `Retirer ${item.title} du panier`);
      row.appendChild(controls);
      cartItemsContainer.appendChild(row);
    });

    if (cart.length === 0) {
      addText(cartItemsContainer, 'p', 'cart-empty-message', 'Votre panier est vide.');
    }
    cartTotal.textContent = money(totalPrice);
    if (checkoutForm && cartPayload) {
      cartPayload.value = JSON.stringify(cart.map(item => ({
        id: item.productId,
        qty: item.quantity,
      })));
      const submitButton = checkoutForm.querySelector('[type="submit"]');
      if (submitButton) submitButton.disabled = cart.length === 0;
    }
    saveCart();
  };

  const addProduct = button => {
    const product = {
      productId: String(button.dataset.productId || ''),
      title: String(button.dataset.title || 'Produit'),
      price: Number(button.dataset.price),
      unit: String(button.dataset.unit || 'unité'),
      stock: Number(button.dataset.stock),
      minQuantity: Number(button.dataset.minQuantity) || 1,
    };
    if (!/^\d+$/.test(product.productId) || !Number.isFinite(product.price) ||
        !Number.isFinite(product.stock) || product.stock <= 0) return;

    const existing = cart.find(item => item.productId === product.productId);
    if (existing) {
      if (existing.quantity + 1 > product.stock) {
        window.alert('La quantité maximale disponible est déjà dans votre panier.');
        return;
      }
      existing.quantity += 1;
      existing.stock = product.stock;
    } else {
      const quantity = Math.max(1, product.minQuantity);
      if (quantity > product.stock) {
        window.alert('Le stock disponible est inférieur à la quantité minimale de commande.');
        return;
      }
      cart.push({ ...product, quantity });
    }
    renderCart();
  };

  document.addEventListener('click', event => {
    const addButton = event.target.closest('[data-add-to-cart]');
    if (addButton) {
      addProduct(addButton);
      return;
    }

    const actionButton = event.target.closest('[data-cart-action]');
    if (actionButton) {
      const item = cart.find(entry => entry.productId === actionButton.dataset.productId);
      if (!item) return;
      if (actionButton.dataset.cartAction === 'remove') {
        cart = cart.filter(entry => entry.productId !== item.productId);
      } else if (actionButton.dataset.cartAction === 'decrease') {
        if (item.quantity > item.minQuantity) {
          item.quantity = Math.max(item.minQuantity, item.quantity - 1);
        }
      } else if (actionButton.dataset.cartAction === 'increase') {
        if (item.quantity + 1 > item.stock) {
          window.alert('La quantité maximale disponible est déjà dans votre panier.');
          return;
        }
        item.quantity += 1;
      }
      renderCart();
      return;
    }

    if (event.target === cartModal) setModalOpen(false);
  });

  cartButton.addEventListener('click', () => setModalOpen(true));
  closeCartButton?.addEventListener('click', () => setModalOpen(false));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') setModalOpen(false);
  });

  if (deliveryMode && addressField && deliveryAddress) {
    const updateDeliveryFields = () => {
      const deliverySelected = deliveryMode.value === 'livraison';
      addressField.classList.toggle('hidden', !deliverySelected);
      deliveryAddress.required = deliverySelected;
    };
    deliveryMode.addEventListener('change', updateDeliveryFields);
    updateDeliveryFields();
  }

  checkoutForm?.addEventListener('submit', event => {
    if (cart.length === 0) {
      event.preventDefault();
      window.alert('Votre panier est vide.');
      return;
    }
    if (cartPayload) {
      cartPayload.value = JSON.stringify(cart.map(item => ({
        id: item.productId,
        qty: item.quantity,
      })));
    }
  });

  const currentUrl = new URL(window.location.href);
  if (currentUrl.searchParams.get('commande') === 'success') {
    cart = [];
    localStorage.removeItem(cartKey);
    currentUrl.searchParams.delete('commande');
    window.history.replaceState({}, '', `${currentUrl.pathname}${currentUrl.search}${currentUrl.hash}`);
  }
  renderCart();
})();
